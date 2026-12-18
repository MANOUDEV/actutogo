<?php
namespace App\Services\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PuzzleCaptchaService
{
    private const PIECE_SIZE = 56;
    private const VISITOR_COOKIE = 'form_security_visitor';

    public function generate(Request $request): array
    {
        if (!config('form-security.puzzle.enabled', true)) {
            return ['enabled' => false];
        }

        $visitorKey = $this->getVisitorKey($request);
        $block = $this->getBlock($visitorKey);

        if ($block > 0) {
            return [
                'success' => false,
                'blocked' => true,
                'retry_after' => $block,
            ];
        }

        if (!extension_loaded('gd')) {
            throw new RuntimeException('L extension GD est nécessaire pour générer le CAPTCHA.');
        }

        $files = $this->getImageFiles();

        if (empty($files)) {
            throw new RuntimeException('Aucune image CAPTCHA disponible dans storage/app/private/captcha.');
        }

        $width = max(240, min(640, (int) config('form-security.puzzle.width', 320)));
        $height = max(160, min(480, (int) config('form-security.puzzle.height', 200)));
        $pieceSize = self::PIECE_SIZE;

        $sourceFile = $files[random_int(0, count($files) - 1)];
        $sourceData = file_get_contents($sourceFile->getPathname());

        if ($sourceData === false) {
            throw new RuntimeException('Impossible de lire une image CAPTCHA.');
        }

        $sourceImage = @imagecreatefromstring($sourceData);

        if (!$sourceImage instanceof \GdImage) {
            throw new RuntimeException('Le format d une image CAPTCHA est invalide.');
        }

        $sourceCanvas = imagecreatetruecolor($width, $height);

        $this->resizeImage($sourceImage, $sourceCanvas, $width, $height);

        imagedestroy($sourceImage);

        $targetX = random_int(25, $width - $pieceSize - 10);
        $targetY = random_int(15, $height - $pieceSize - 10);

        [$startX, $startY] = $this->generateStartPosition(
            $width,
            $height,
            $pieceSize,
            $targetX,
            $targetY
        );

        $background = imagecreatetruecolor($width, $height);
        imagecopy($background, $sourceCanvas, 0, 0, 0, 0, $width, $height);

        $piece = imagecreatetruecolor($pieceSize, $pieceSize);
        imagealphablending($piece, false);
        imagesavealpha($piece, true);

        $transparent = imagecolorallocatealpha($piece, 0, 0, 0, 127);
        imagefill($piece, 0, 0, $transparent);

        $points = $this->getPiecePoints();

        imagecopy(
            $piece,
            $sourceCanvas,
            0,
            0,
            $targetX,
            $targetY,
            $pieceSize,
            $pieceSize
        );

        $this->applyPieceMask($piece, $points);

        imagealphablending($background, true);

        $holeColor = imagecolorallocatealpha($background, 20, 20, 20, 65);
        $borderColor = imagecolorallocate($background, 255, 255, 255);

        imagefilledpolygon(
            $background,
            $this->offsetPoints($points, $targetX, $targetY),
            (int) (count($points) / 2),
            $holeColor
        );

        imagepolygon(
            $background,
            $this->offsetPoints($points, $targetX, $targetY),
            (int) (count($points) / 2),
            $borderColor
        );

        $pieceBorder = imagecolorallocate($piece, 255, 255, 255);

        imagepolygon(
            $piece,
            $points,
            (int) (count($points) / 2),
            $pieceBorder
        );

        $challengeId = bin2hex(random_bytes(32));

        $challengeMinutes = max(
            1,
            (int) config('form-security.puzzle.challenge_minutes', 3)
        );

        $this->cache()->put(
            $this->getChallengeKey($challengeId),
            [
                'visitor_key' => $visitorKey,
                'target_x' => $targetX,
                'target_y' => $targetY,
                'created_at' => now()->timestamp,
            ],
            now()->addMinutes($challengeMinutes)
        );

        $result = [
            'success' => true,
            'challenge_id' => $challengeId,
            'background' => $this->toDataUri($background),
            'piece' => $this->toDataUri($piece),
            'width' => $width,
            'height' => $height,
            'piece_width' => $pieceSize,
            'piece_height' => $pieceSize,
            'start_x' => $startX,
            'start_y' => $startY,
            'expires_in' => $challengeMinutes * 60,
        ];

        imagedestroy($sourceCanvas);
        imagedestroy($background);
        imagedestroy($piece);

        return $result;
    }

    public function verify(
        Request $request,
        string $challengeId,
        int $x,
        int $y
    ): array {
        if (!config('form-security.puzzle.enabled', true)) {
            return ['success' => true];
        }

        $visitorKey = $this->getVisitorKey($request);
        $block = $this->getBlock($visitorKey);

        if ($block > 0) {
            return [
                'success' => false,
                'blocked' => true,
                'retry_after' => $block,
            ];
        }

        $challengeKey = $this->getChallengeKey($challengeId);
        $challenge = $this->cache()->get($challengeKey);

        if (!is_array($challenge)) {
            return [
                'success' => false,
                'message' => 'Challenge expiré ou invalide.',
                'expired' => true,
            ];
        }

        if (
            !hash_equals(
                (string) ($challenge['visitor_key'] ?? ''),
                $visitorKey
            )
        ) {
            return [
                'success' => false,
                'message' => 'Challenge invalide.',
            ];
        }

        $tolerance = max(
            0,
            (int) config('form-security.puzzle.tolerance', 5)
        );

        $validX = abs($x - (int) $challenge['target_x']) <= $tolerance;
        $validY = abs($y - (int) $challenge['target_y']) <= $tolerance;

        $failuresKey = $this->getFailuresKey($visitorKey);

        if ($validX && $validY) {
            $this->cache()->forget($challengeKey);
            $this->cache()->forget($failuresKey);

            return [
                'success' => true,
                'blocked' => false,
                'message' => 'CAPTCHA validé.',
            ];
        }

        $blockMinutes = max(
            1,
            (int) config('form-security.puzzle.block_minutes', 10)
        );

        $this->cache()->add(
            $failuresKey,
            0,
            now()->addMinutes($blockMinutes)
        );

        $failures = $this->cache()->increment($failuresKey);

        $maxAttempts = max(
            1,
            (int) config('form-security.puzzle.attempts', 3)
        );

        if ($failures >= $maxAttempts) {
            $this->cache()->put(
                $this->getBlockKey($visitorKey),
                now()->addMinutes($blockMinutes)->timestamp,
                now()->addMinutes($blockMinutes)
            );

            $this->cache()->forget($failuresKey);
            $this->cache()->forget($challengeKey);

            return [
                'success' => false,
                'blocked' => true,
                'retry_after' => $blockMinutes * 60,
                'message' => 'Nombre maximum de tentatives atteint.',
            ];
        }

        return [
            'success' => false,
            'blocked' => false,
            'attempts_remaining' => $maxAttempts - $failures,
            'message' => 'Position incorrecte. Réessayez.',
        ];
    }

    private function getImageFiles(): array
    {
        $directory = storage_path('app/private/captcha');

        if (!File::isDirectory($directory)) {
            return [];
        }

        return array_values(array_filter(
            File::files($directory),
            fn($file) => in_array(
                strtolower($file->getExtension()),
                ['jpg', 'jpeg', 'png']
            )
        ));
    }

    private function resizeImage(
        \GdImage $source,
        \GdImage $destination,
        int $width,
        int $height
    ): void {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $scale = max(
            $width / $sourceWidth,
            $height / $sourceHeight
        );

        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);

        $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
        $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);

        imagecopyresampled(
            $destination,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            $width,
            $height,
            $cropWidth,
            $cropHeight
        );
    }

    private function getPiecePoints(): array
    {
        return [
            8,
            8,
            20,
            8,
            20,
            4,
            22,
            1,
            26,
            0,
            30,
            1,
            32,
            4,
            32,
            8,
            48,
            8,
            48,
            20,
            52,
            20,
            55,
            22,
            56,
            26,
            55,
            30,
            52,
            32,
            48,
            32,
            48,
            48,
            36,
            48,
            36,
            52,
            34,
            55,
            30,
            56,
            26,
            55,
            24,
            52,
            24,
            48,
            8,
            48,
            8,
            36,
            4,
            36,
            1,
            34,
            0,
            30,
            1,
            26,
            4,
            24,
            8,
            24,
        ];
    }

    private function applyPieceMask(
        \GdImage $piece,
        array $points
    ): void {
        $size = self::PIECE_SIZE;

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (!$this->pointInsidePolygon($x, $y, $points)) {
                    imagesetpixel(
                        $piece,
                        $x,
                        $y,
                        imagecolorallocatealpha($piece, 0, 0, 0, 127)
                    );
                }
            }
        }
    }

    private function pointInsidePolygon(
        int $x,
        int $y,
        array $points
    ): bool {
        $inside = false;
        $count = count($points) / 2;

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = $points[$i * 2];
            $yi = $points[$i * 2 + 1];
            $xj = $points[$j * 2];
            $yj = $points[$j * 2 + 1];

            $intersects = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 0.000001) + $xi);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    private function offsetPoints(
        array $points,
        int $offsetX,
        int $offsetY
    ): array {
        $result = [];

        for ($i = 0; $i < count($points); $i += 2) {
            $result[] = $points[$i] + $offsetX;
            $result[] = $points[$i + 1] + $offsetY;
        }

        return $result;
    }

    private function generateStartPosition(
        int $width,
        int $height,
        int $pieceSize,
        int $targetX,
        int $targetY
    ): array {
        for ($i = 0; $i < 100; $i++) {
            $x = random_int(0, $width - $pieceSize);
            $y = random_int(0, $height - $pieceSize);

            if (sqrt(($x - $targetX) ** 2 + ($y - $targetY) ** 2) >= 80) {
                return [$x, $y];
            }
        }

        return [0, 0];
    }

    private function toDataUri(\GdImage $image): string
    {
        ob_start();
        imagepng($image);
        $data = ob_get_clean();

        if ($data === false) {
            throw new RuntimeException('Impossible de générer une image CAPTCHA.');
        }

        return 'data:image/png;base64,' . base64_encode($data);
    }

    private function getVisitorKey(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (
            !is_string($visitorId)
            || !preg_match('/^[a-f0-9]{64}$/', $visitorId)
        ) {
            throw new RuntimeException(
                'Identifiant de visiteur absent. Initialisez la sécurité du formulaire avant de générer le CAPTCHA.'
            );
        }

        return hash_hmac(
            'sha256',
            $visitorId,
            config('app.key')
        );
    }

    private function getBlock(int|string $visitorKey): int
    {
        $expiresAt = $this->cache()->get($this->getBlockKey($visitorKey));

        if (!$expiresAt) {
            return 0;
        }

        $remaining = (int) $expiresAt - now()->timestamp;

        if ($remaining <= 0) {
            $this->cache()->forget($this->getBlockKey($visitorKey));

            return 0;
        }

        return $remaining;
    }

    private function getChallengeKey(string $challengeId): string
    {
        return 'form_security:puzzle:challenge:' . hash('sha256', $challengeId);
    }

    private function getFailuresKey(string $visitorKey): string
    {
        return 'form_security:puzzle:failures:' . $visitorKey;
    }

    private function getBlockKey(string $visitorKey): string
    {
        return 'form_security:puzzle:block:' . $visitorKey;
    }

    private function cache()
    {
        return Cache::store(config('form-security.cache.store'));
    }
}
