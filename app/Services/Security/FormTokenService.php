<?php
namespace App\Services\Security;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class FormTokenService
{
    private const VISITOR_COOKIE = 'form_security_visitor';

    public function generate(string $formKey, ?Request $request = null): string
    {
        $request ??= request();

        $visitorId = $this->getVisitorId($request);
        $token = Str::random(64);
        $expiration = max(
            1,
            (int) config('form-security.token.expiration_minutes', 15)
        );

        $this->cache()->put(
            $this->getCacheKey($token),
            [
                'form_key' => $formKey,
                'visitor_id' => $this->hashVisitorId($visitorId),
                'created_at' => now()->timestamp,
            ],
            now()->addMinutes($expiration)
        );

        return $token;
    }

    public function validate(
        string $token,
        string $formKey,
        ?Request $request = null
    ): bool {
        if ($token === '') {
            return false;
        }

        $request ??= request();

        $data = $this->cache()->get(
            $this->getCacheKey($token)
        );

        return $this->isValidData($data, $formKey, $request);
    }

    public function consume(
        string $token,
        string $formKey,
        ?Request $request = null
    ): bool {
        if ($token === '') {
            return false;
        }

        $request ??= request();

        $cache = $this->cache();
        $key = $this->getCacheKey($token);

        if (!config('form-security.token.one_time', true)) {
            return $this->isValidData(
                $cache->get($key),
                $formKey,
                $request
            );
        }

        $store = $cache->getStore();

        if (!$store instanceof DatabaseStore) {
            throw new RuntimeException(
                'Le magasin de cache configuré doit être DatabaseStore.'
            );
        }

        $lock = $store->lock(
            $this->getLockKey($token),
            10
        );

        return $lock->get(function () use (
            $cache,
            $key,
            $formKey,
            $request
        ) {
            $data = $cache->get($key);

            if (!$this->isValidData($data, $formKey, $request)) {
                return false;
            }

            $cache->forget($key);

            return true;
        }) === true;
    }

    public function getCreatedAt(
        string $token,
        string $formKey,
        ?Request $request = null
    ): ?int {
        if ($token === '') {
            return null;
        }

        $request ??= request();

        $data = $this->cache()->get(
            $this->getCacheKey($token)
        );

        if (!$this->isValidData($data, $formKey, $request)) {
            return null;
        }

        return (int) $data['created_at'];
    }

    public function getVisitorCookie(?Request $request = null): array
    {
        $request ??= request();

        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (
            !is_string($visitorId)
            || !preg_match('/^[a-f0-9]{64}$/', $visitorId)
        ) {
            $visitorId = bin2hex(random_bytes(32));
        }

        return [
            'name' => self::VISITOR_COOKIE,
            'value' => $visitorId,
            'minutes' => 60 * 24 * 30,
            'secure' => (bool) config('session.secure', false),
            'http_only' => true,
            'same_site' => config('session.same_site', 'lax'),
        ];
    }

    private function isValidData(
        mixed $data,
        string $formKey,
        Request $request
    ): bool {
        if (!is_array($data)) {
            return false;
        }

        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (
            !is_string($visitorId)
            || !preg_match('/^[a-f0-9]{64}$/', $visitorId)
        ) {
            return false;
        }

        return hash_equals(
            (string) ($data['form_key'] ?? ''),
            $formKey
        ) && hash_equals(
            (string) ($data['visitor_id'] ?? ''),
            $this->hashVisitorId($visitorId)
        ) && isset($data['created_at'])
            && is_numeric($data['created_at']);
    }

    private function getVisitorId(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (
            !is_string($visitorId)
            || !preg_match('/^[a-f0-9]{64}$/', $visitorId)
        ) {
            throw new RuntimeException(
                'Identifiant de visiteur absent. Le cookie de sécurité doit être initialisé.'
            );
        }

        return $visitorId;
    }

    private function hashVisitorId(string $visitorId): string
    {
        return hash_hmac(
            'sha256',
            $visitorId,
            config('app.key')
        );
    }

    private function getCacheKey(string $token): string
    {
        return 'form_security:token:' . hash('sha256', $token);
    }

    private function getLockKey(string $token): string
    {
        return 'form_security:token_lock:' . hash('sha256', $token);
    }

    private function cache()
    {
        return Cache::store(
            config('form-security.cache.store')
        );
    }
}
