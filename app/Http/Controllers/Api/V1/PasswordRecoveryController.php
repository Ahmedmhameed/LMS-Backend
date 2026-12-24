<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordRecoveryController extends Controller
{
    use PasswordValidationRules;

    public const LINK_REQUESTED = 'If an account exists for that email address, a password reset link will be sent.';

    public function sendLink(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        try {
            Password::broker()->sendResetLink($credentials);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        return response()->json(['message' => __(self::LINK_REQUESTED)]);
    }

    public function reset(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => $this->passwordRules(),
            'password_confirmation' => ['required', 'string'],
        ]);

        $status = DB::transaction(fn () => Password::broker()->reset(
            $credentials,
            function (User $user, #[\SensitiveParameter] string $password): void {
                $user->forceFill(['password' => Hash::make($password)]);
                $user->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
            },
        ));

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __('This password reset link is invalid or has expired.')], 422);
        }

        return response()->json(['message' => __('Your password has been reset.')]);
    }
}
