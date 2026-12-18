<?php
namespace App\Services\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RateLimitService
{
    public function tooManyAttempts(
        Request $request,
        string $formKey
    ): bool {
        if (!config('form-security.rate_limit.enabled', true)) {
            return false;
        }

        return RateLimiter::tooManyAttempts(
            $this->getKey($request, $formKey),
            (int) config('form-security.rate_limit.max_attempts', 10)
        );
    }

    public function hit(Request $request, string $formKey): int
    {
        if (!config('form-security.rate_limit.enabled', true)) {
            return 0;
        }

        $key = $this->getKey($request, $formKey);

        RateLimiter::hit(
            $key,
            (int) config('form-security.rate_limit.decay_minutes', 1) * 60
        );

        return RateLimiter::attempts($key);
    }

    public function remaining(Request $request, string $formKey): int
    {
        if (!config('form-security.rate_limit.enabled', true)) {
            return PHP_INT_MAX;
        }

        $key = $this->getKey($request, $formKey);

        return RateLimiter::remaining(
            $key,
            (int) config('form-security.rate_limit.max_attempts', 10)
        );
    }

    public function availableIn(Request $request, string $formKey): int
    {
        if (!config('form-security.rate_limit.enabled', true)) {
            return 0;
        }

        return RateLimiter::availableIn(
            $this->getKey($request, $formKey)
        );
    }

    public function clear(Request $request, string $formKey): void
    {
        RateLimiter::clear($this->getKey($request, $formKey));
    }

    private function getKey(Request $request, string $formKey): string
    {
        $ip = $request->ip() ?? 'unknown';

        return 'form_security:rate_limit:' . hash_hmac(
            'sha256',
            $formKey . '|' . $ip,
            config('app.key')
        );
    }
}
