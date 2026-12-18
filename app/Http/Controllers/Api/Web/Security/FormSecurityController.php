<?php
namespace App\Http\Controllers\Api\Web\Security;

use App\Http\Controllers\Api\BaseController;
use App\Services\Security\CaptchaService;
use App\Services\Security\FormTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FormSecurityController extends BaseController
{
    private const VISITOR_COOKIE = 'form_security_visitor';

    public function initialize(
        Request $request,
        FormTokenService $tokens
    ) {
        $validator = Validator::make($request->all(), [
            'form_key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                'Les données du formulaire sont invalides.',
                $validator->errors()->toArray(),
                422
            );
        }

        $formKey = $request->input('form_key');
        $form = $this->getEnabledForm($formKey);

        if (!$form) {
            return $this->sendError(
                'Ce formulaire n’est pas autorisé.',
                [],
                404
            );
        }

        try {
            $cookie = $tokens->getVisitorCookie($request);

            $request->cookies->set(
                $cookie['name'],
                $cookie['value']
            );

            $token = $tokens->generate($formKey, $request);

            $tokenExpiration = max(
                1,
                (int) config('form-security.token.expiration_minutes', 15)
            );

            $response = $this->sendResponse(
                [
                    'form_key' => $formKey,
                    'form_token' => $token,
                    'level' => $form['level'],
                    'expires_in' => $tokenExpiration * 60,
                ],
                'Sécurité du formulaire initialisée.'
            );

            return $response->cookie(
                $cookie['name'],
                $cookie['value'],
                $cookie['minutes'],
                '/',
                null,
                $cookie['secure'],
                $cookie['http_only'],
                false,
                $cookie['same_site']
            );
        } catch (Throwable $exception) {
            Log::error('Form security initialization failed', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->sendError(
                'Impossible d’initialiser la sécurité du formulaire.',
                [],
                500
            );
        }
    }

    public function generatePuzzle(
        Request $request,
        CaptchaService $captcha
    ) {
        $validator = Validator::make($request->all(), [
            'form_key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ],
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                'Les données du formulaire sont invalides.',
                $validator->errors()->toArray(),
                422
            );
        }

        $formKey = $request->input('form_key');

        if (!$this->getEnabledForm($formKey)) {
            return $this->sendError(
                'Ce formulaire n’est pas autorisé.',
                [],
                404
            );
        }

        if (!$this->hasValidVisitorCookie($request)) {
            return $this->sendError(
                'Initialisez la sécurité du formulaire avant de générer le CAPTCHA.',
                [],
                419
            );
        }

        try {
            $result = $captcha->generatePuzzle($request);

            if (!($result['success'] ?? false)) {
                $blocked = (bool) ($result['blocked'] ?? false);

                return $this->sendError(
                    $result['message'] ?? 'Impossible de générer le CAPTCHA.',
                    [
                        'blocked' => $blocked,
                        'retry_after' => $result['retry_after'] ?? null,
                    ],
                    $blocked ? 429 : 422
                );
            }

            return $this->sendResponse(
                $result,
                'CAPTCHA généré avec succès.'
            );
        } catch (Throwable $exception) {
            Log::error('Puzzle CAPTCHA generation failed', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->sendError(
                'Impossible de générer le CAPTCHA.',
                [],
                500
            );
        }
    }

    public function verifyPuzzle(
        Request $request,
        CaptchaService $captcha
    ) {
        if (!$this->hasValidVisitorCookie($request)) {
            return $this->sendError(
                'Initialisez la sécurité du formulaire avant de vérifier le CAPTCHA.',
                [],
                419
            );
        }

        $validator = Validator::make($request->all(), [
            'form_key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ],
            'challenge_id' => [
                'required',
                'string',
                'size:64',
                'regex:/^[a-f0-9]{64}$/',
            ],
            'x' => ['required', 'integer', 'min:0', 'max:640'],
            'y' => ['required', 'integer', 'min:0', 'max:480'],
        ]);

        if ($validator->fails()) {
            return $this->sendError(
                'Les données de vérification sont invalides.',
                $validator->errors()->toArray(),
                422
            );
        }

        $formKey = $request->input('form_key');

        if (!$this->getEnabledForm($formKey)) {
            return $this->sendError(
                'Ce formulaire n’est pas autorisé.',
                [],
                404
            );
        }

        try {
            $result = $captcha->verifyPuzzleAndCreateProof(
                $request,
                $formKey,
                $request->input('challenge_id'),
                (int) $request->input('x'),
                (int) $request->input('y')
            );

            if (!($result['success'] ?? false)) {
                $blocked = (bool) ($result['blocked'] ?? false);

                return $this->sendError(
                    $result['message'] ?? 'La vérification du puzzle a échoué.',
                    [
                        'blocked' => $blocked,
                        'retry_after' => $result['retry_after'] ?? null,
                        'attempts_remaining' => $result['attempts_remaining'] ?? null,
                        'expired' => $result['expired'] ?? false,
                    ],
                    $blocked ? 429 : 422
                );
            }

            return $this->sendResponse(
                [
                    'proof' => $result['proof'] ?? null,
                    'expires_in' => $result['expires_in'] ?? null,
                ],
                'Puzzle validé avec succès.'
            );
        } catch (Throwable $exception) {
            Log::error('Puzzle CAPTCHA verification failed', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->sendError(
                'Impossible de vérifier le puzzle.',
                [],
                500
            );
        }
    }

    private function getEnabledForm(string $formKey): ?array
    {
        $form = config("form-security.forms.{$formKey}");

        if (
            !is_array($form)
            || !($form['enabled'] ?? false)
        ) {
            return null;
        }

        $level = $form['level'] ?? null;

        if (
            !is_string($level)
            || !is_array(config("form-security.levels.{$level}"))
        ) {
            return null;
        }

        return $form;
    }

    private function hasValidVisitorCookie(Request $request): bool
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        return is_string($visitorId)
            && preg_match('/^[a-f0-9]{64}$/', $visitorId) === 1;
    }
}
