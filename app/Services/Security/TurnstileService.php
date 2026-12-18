<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileService
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function verify(
        string $token,
        ?string $ip = null
    ): array {
        if (!config('form-security.turnstile.enabled', true)) {
            return [
                'success' => true,
                'enabled' => false,
            ];
        }

        $secretKey = config('form-security.turnstile.secret_key');

        if (!is_string($secretKey) || $secretKey === '') {
            return $this->failure(
                'missing_secret_key',
                'La clé secrète Cloudflare Turnstile est absente.'
            );
        }

        if ($token === '') {
            return $this->failure(
                'missing_token',
                'Le jeton Cloudflare Turnstile est obligatoire.'
            );
        }

        try {
            $response = Http::asForm()
                ->timeout(
                    max(1, (int) config('form-security.turnstile.timeout', 10))
                )
                ->post(self::VERIFY_URL, [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $ip,
                ]);

            if (!$response->successful()) {
                Log::warning('Cloudflare Turnstile HTTP error', [
                    'status' => $response->status(),
                ]);

                return $this->failure(
                    'service_unavailable',
                    'Le service Cloudflare est temporairement indisponible.'
                );
            }

            $data = $response->json();

            if (!is_array($data)) {
                return $this->failure(
                    'invalid_response',
                    'La réponse de Cloudflare est invalide.'
                );
            }

            if (!($data['success'] ?? false)) {
                Log::warning('Cloudflare Turnstile verification failed', [
                    'error_codes' => $data['error-codes'] ?? [],
                ]);

                return [
                    'success' => false,
                    'event' => 'turnstile_verification_failed',
                    'message' => 'La vérification Cloudflare a échoué.',
                    'error_codes' => $data['error-codes'] ?? [],
                ];
            }

            $hostname = $data['hostname'] ?? null;

            $testMode = (bool) config(
                'form-security.turnstile.test_mode',
                false
            );

            $testHostname = config(
                'form-security.turnstile.test_hostname',
                'example.com'
            );

            $expectedHostname = parse_url(
                config('app.url'),
                PHP_URL_HOST
            );

            $isTestHostname = $testMode
                && app()->environment(['local', 'testing'])
                && is_string($hostname)
                && is_string($testHostname)
                && $testHostname !== ''
                && hash_equals(
                    strtolower($testHostname),
                    strtolower($hostname)
                );

            $isExpectedHostname = is_string($hostname)
                && $hostname !== ''
                && is_string($expectedHostname)
                && $expectedHostname !== ''
                && hash_equals(
                    strtolower($expectedHostname),
                    strtolower($hostname)
                );

            if (!$isTestHostname && !$isExpectedHostname) {
                Log::warning('Cloudflare Turnstile hostname mismatch', [
                    'hostname' => $hostname,
                    'expected_hostname' => $expectedHostname,
                    'test_mode' => $testMode,
                    'environment' => app()->environment(),
                ]);

                return $this->failure(
                    'invalid_hostname',
                    'Le domaine de vérification Cloudflare est invalide.'
                );
            }

            return [
                'success' => true,
                'enabled' => true,
                'hostname' => $hostname,
                'challenge_ts' => $data['challenge_ts'] ?? null,
            ];
        } catch (Throwable $exception) {
            Log::error('Cloudflare Turnstile connection failed', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->failure(
                'connection_error',
                'Impossible de contacter Cloudflare Turnstile.'
            );
        }
    }

    private function failure(
        string $event,
        string $message
    ): array {
        return [
            'success' => false,
            'event' => $event,
            'message' => $message,
        ];
    }
}
