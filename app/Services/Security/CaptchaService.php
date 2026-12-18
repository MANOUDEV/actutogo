<?php
namespace App\Services\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class CaptchaService
{
    private const VISITOR_COOKIE = 'form_security_visitor';

    public function __construct(
        private PuzzleCaptchaService $puzzleCaptcha,
        private TurnstileService $turnstile
    ) {}

    public function generatePuzzle(Request $request): array
    {
        if (!$this->isEnabled('puzzle')) {
            return [
                'success' => true,
                'enabled' => false,
            ];
        }

        return $this->puzzleCaptcha->generate($request);
    }

    public function verifyPuzzle(
        Request $request,
        string $challengeId,
        int $x,
        int $y
    ): array {
        if (!$this->isEnabled('puzzle')) {
            return [
                'success' => true,
                'enabled' => false,
            ];
        }

        return $this->puzzleCaptcha->verify(
            $request,
            $challengeId,
            $x,
            $y
        );
    }

    public function verifyPuzzleAndCreateProof(
        Request $request,
        string $formKey,
        string $challengeId,
        int $x,
        int $y
    ): array {
        $result = $this->verifyPuzzle(
            $request,
            $challengeId,
            $x,
            $y
        );

        if (!($result['success'] ?? false)) {
            return $result;
        }

        if (!$this->isEnabled('puzzle')) {
            return [
                'success' => true,
                'enabled' => false,
            ];
        }

        $proof = Str::random(64);

        $expiration = max(
            1,
            (int) config('form-security.puzzle.challenge_minutes', 3)
        );

        $this->cache()->put(
            $this->getProofKey($proof),
            [
                'form_key' => $formKey,
                'visitor_key' => $this->getVisitorKey($request),
                'created_at' => now()->timestamp,
            ],
            now()->addMinutes($expiration)
        );

        return [
            'success' => true,
            'proof' => $proof,
            'expires_in' => $expiration * 60,
            'message' => 'Puzzle validé.',
        ];
    }

    public function verifyProof(
        Request $request,
        string $formKey,
        string $proof
    ): bool {
        if (!$this->isEnabled('puzzle')) {
            return true;
        }

        if ($proof === '') {
            return false;
        }

        $data = $this->cache()->get(
            $this->getProofKey($proof)
        );

        return $this->isValidProof(
            $data,
            $request,
            $formKey
        );
    }

    public function consumeProof(
        Request $request,
        string $formKey,
        string $proof
    ): bool {
        if (!$this->isEnabled('puzzle')) {
            return true;
        }

        if (!$this->verifyProof($request, $formKey, $proof)) {
            return false;
        }

        $data = $this->cache()->pull(
            $this->getProofKey($proof)
        );

        return $this->isValidProof(
            $data,
            $request,
            $formKey
        );
    }

    public function verifyTurnstile(
        string $token,
        ?string $ip = null
    ): array {
        if (!$this->isEnabled('turnstile')) {
            return [
                'success' => true,
                'enabled' => false,
            ];
        }

        return $this->turnstile->verify($token, $ip);
    }

    public function verifyAll(
        Request $request,
        string $challengeId = '',
        int $x = -1,
        int $y = -1,
        string $turnstileToken = '',
        bool $requirePuzzle = true,
        bool $requireTurnstile = true,
        string $formKey = '',
        string $puzzleProof = ''
    ): array {
        $results = [];

        if ($requireTurnstile && $this->isEnabled('turnstile')) {
            $turnstileResult = $this->verifyTurnstile(
                $turnstileToken,
                $request->ip()
            );

            if (!($turnstileResult['success'] ?? false)) {
                return [
                    'success' => false,
                    'captcha' => 'turnstile',
                    'result' => $turnstileResult,
                ];
            }

            $results['turnstile'] = $turnstileResult;
        }

        if ($requirePuzzle && $this->isEnabled('puzzle')) {
            if (!$this->consumeProof($request, $formKey, $puzzleProof)) {
                return [
                    'success' => false,
                    'captcha' => 'puzzle',
                    'result' => [
                        'success' => false,
                        'message' => 'Preuve de validation du puzzle invalide ou expirée.',
                    ],
                ];
            }

            $results['puzzle'] = [
                'success' => true,
            ];
        }

        return [
            'success' => true,
            'results' => $results,
        ];
    }

    private function isValidProof(
        mixed $data,
        Request $request,
        string $formKey
    ): bool {
        if (!is_array($data)) {
            return false;
        }

        return hash_equals(
            (string) ($data['form_key'] ?? ''),
            $formKey
        ) && hash_equals(
            (string) ($data['visitor_key'] ?? ''),
            $this->getVisitorKey($request)
        ) && isset($data['created_at']);
    }

    private function isEnabled(string $captcha): bool
    {
        return config('form-security.enabled', true)
            && config("form-security.{$captcha}.enabled", true);
    }

    private function getVisitorKey(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (
            !is_string($visitorId)
            || !preg_match('/^[a-f0-9]{64}$/', $visitorId)
        ) {
            throw new RuntimeException(
                'Identifiant de visiteur absent. Initialisez la sécurité du formulaire avant de vérifier la preuve CAPTCHA.'
            );
        }

        return hash_hmac(
            'sha256',
            $visitorId,
            config('app.key')
        );
    }

    private function getProofKey(string $proof): string
    {
        return 'form_security:captcha:proof:' . hash('sha256', $proof);
    }

    private function cache()
    {
        return Cache::store(
            config('form-security.cache.store')
        );
    }
}
