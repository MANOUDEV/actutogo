<?php
namespace App\Services\Security;

use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SecurityLogger
{
    public function log(
        string $event,
        ?string $formKey = null,
        string $severity = 'warning',
        array $metadata = [],
        ?Request $request = null
    ): void {
        if (!config('form-security.logging.enabled', true)) {
            return;
        }

        $request ??= request();

        try {
            SecurityLog::create([
                'event' => $event,
                'form_key' => $formKey,
                'severity' => $severity,
                'ip_hash' => $request->ip()
                    ? hash_hmac('sha256', $request->ip(), config('app.key'))
                    : null,
                'user_agent_hash' => $request->userAgent()
                    ? hash_hmac('sha256', $request->userAgent(), config('app.key'))
                    : null,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Security logging failed', [
                'event' => $event,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
