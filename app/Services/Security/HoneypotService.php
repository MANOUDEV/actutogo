<?php
namespace App\Services\Security;

use Illuminate\Http\Request;

class HoneypotService
{
    public function validate(Request $request): bool
    {
        if (!config('form-security.honeypot.enabled', true)) {
            return true;
        }

        $field = config('form-security.honeypot.field', 'website');

        return !$request->filled($field);
    }

    public function isBot(Request $request): bool
    {
        return !$this->validate($request);
    }
}
