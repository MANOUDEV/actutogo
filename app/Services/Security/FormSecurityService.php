<?php
namespace App\Services\Security;

use Illuminate\Http\Request;

class FormSecurityService
{
    public function __construct(
        private FormTokenService $tokens,
        private HoneypotService $honeypot,
        private RateLimitService $rateLimiter,
        private CaptchaService $captcha,
        private SecurityLogger $logger
    ) {}

    public function validate(
        Request $request,
        string $formKey,
        ?string $level = null
    ): array {
        if (!config('form-security.enabled', true)) {
            return [
                'success' => true,
                'security_disabled' => true,
            ];
        }

        $level ??= config('form-security.default_level', 'standard');
        $protections = config("form-security.levels.{$level}");

        if (!is_array($protections)) {
            return $this->failure(
                'invalid_security_level',
                $formKey,
                'Niveau de sécurité invalide.',
                500,
                $request
            );
        }

        $requireRateLimit = (bool) ($protections['rate_limit'] ?? false)
            && config('form-security.rate_limit.enabled', true);

        $requireHoneypot = (bool) ($protections['honeypot'] ?? false)
            && config('form-security.honeypot.enabled', true);

        $requireTiming = (bool) ($protections['timing'] ?? false)
            && config('form-security.timing.enabled', true);

        $requireToken = (bool) ($protections['token'] ?? false)
            && config('form-security.token.enabled', true);

        $requirePuzzle = (bool) ($protections['puzzle'] ?? false)
            && config('form-security.puzzle.enabled', true);

        $requireTurnstile = (bool) ($protections['turnstile'] ?? false)
            && config('form-security.turnstile.enabled', true);

        if ($requireTiming && !$requireToken) {
            return $this->failure(
                'invalid_security_configuration',
                $formKey,
                'La protection temporelle nécessite un jeton de formulaire.',
                500,
                $request
            );
        }

        if ($requireRateLimit) {
            if ($this->rateLimiter->tooManyAttempts($request, $formKey)) {
                $retryAfter = $this->rateLimiter->availableIn(
                    $request,
                    $formKey
                );

                $this->logger->log(
                    'rate_limit_exceeded',
                    $formKey,
                    'warning',
                    ['retry_after' => $retryAfter],
                    $request
                );

                return [
                    'success' => false,
                    'status' => 429,
                    'event' => 'rate_limit_exceeded',
                    'message' => 'Trop de tentatives. Veuillez réessayer plus tard.',
                    'retry_after' => $retryAfter,
                ];
            }

            $this->rateLimiter->hit($request, $formKey);
        }

        if (
            $requireHoneypot
            && !$this->honeypot->validate($request)
        ) {
            return $this->failure(
                'honeypot_triggered',
                $formKey,
                'Soumission rejetée.',
                422,
                $request,
                'critical'
            );
        }

        $token = '';

        if ($requireToken) {
            $token = (string) $request->input('_form_token', '');

            if ($requireTiming) {
                $createdAt = $this->tokens->getCreatedAt(
                    $token,
                    $formKey,
                    $request
                );

                if ($createdAt === null) {
                    return $this->failure(
                        'invalid_form_token',
                        $formKey,
                        'Jeton de sécurité invalide ou expiré.',
                        419,
                        $request
                    );
                }

                $elapsed = now()->timestamp - $createdAt;

                $minimumSeconds = max(
                    0,
                    (int) config('form-security.timing.minimum_seconds', 2)
                );

                if ($elapsed < $minimumSeconds || $elapsed > 86400) {
                    return $this->failure(
                        'invalid_form_duration',
                        $formKey,
                        'Le délai de soumission du formulaire est invalide.',
                        422,
                        $request
                    );
                }
            } elseif (!$this->tokens->validate($token, $formKey, $request)) {
                return $this->failure(
                    'invalid_form_token',
                    $formKey,
                    'Jeton de sécurité invalide ou expiré.',
                    419,
                    $request
                );
            }
        }

        if ($requirePuzzle || $requireTurnstile) {
            $captchaResult = $this->captcha->verifyAll(
                $request,
                turnstileToken: (string) $request->input(
                    'cf-turnstile-response',
                    ''
                ),
                requirePuzzle: $requirePuzzle,
                requireTurnstile: $requireTurnstile,
                formKey: $formKey,
                puzzleProof: (string) $request->input(
                    '_captcha_proof',
                    ''
                )
            );

            if (!($captchaResult['success'] ?? false)) {
                $this->logger->log(
                    'captcha_validation_failed',
                    $formKey,
                    'warning',
                    [
                        'captcha' => $captchaResult['captcha'] ?? 'unknown',
                    ],
                    $request
                );

                return [
                    'success' => false,
                    'status' => 422,
                    'event' => 'captcha_validation_failed',
                    'message' => 'La vérification CAPTCHA a échoué.',
                    'captcha' => $captchaResult['captcha'] ?? null,
                    'details' => $captchaResult['result'] ?? [],
                ];
            }
        }

        if (
            $requireToken
            && !$this->tokens->consume($token, $formKey, $request)
        ) {
            return $this->failure(
                'form_token_consumption_failed',
                $formKey,
                'Le jeton du formulaire a déjà été utilisé ou est invalide.',
                419,
                $request
            );
        }

        $this->logger->log(
            'form_security_passed',
            $formKey,
            'info',
            ['level' => $level],
            $request
        );

        return [
            'success' => true,
            'level' => $level,
            'message' => 'Vérifications de sécurité réussies.',
        ];
    }

    private function failure(
        string $event,
        string $formKey,
        string $message,
        int $status,
        Request $request,
        string $severity = 'warning'
    ): array {
        $this->logger->log(
            $event,
            $formKey,
            $severity,
            [],
            $request
        );

        return [
            'success' => false,
            'status' => $status,
            'event' => $event,
            'message' => $message,
        ];
    }
}
