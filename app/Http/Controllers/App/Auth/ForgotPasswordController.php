<?php

namespace App\Http\Controllers\App\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    private const CODE_EXPIRE_MINUTES = 15;

    public function forgot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower($validated['email']);
        $user = $this->appUserByEmail($email);

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => ['No account was found for this email address.'],
            ]);
        }

        if ($user->password === null) {
            throw ValidationException::withMessages([
                'email' => ['This account uses Google Sign-In. Password reset is not available.'],
            ]);
        }

        $code = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ],
        );

        try {
            Mail::to($user->email)->send(new PasswordResetCodeMail(
                userName: $user->name,
                code: $code,
                expiresInMinutes: self::CODE_EXPIRE_MINUTES,
            ));
        } catch (\Throwable $e) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            report($e);

            return response()->json([
                'message' => 'The account exists, but the reset code could not be emailed. Please try again.',
            ], 500);
        }

        return response()->json([
            'message' => 'A verification code was sent to your email.',
            'expires_in_minutes' => self::CODE_EXPIRE_MINUTES,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $this->assertValidResetCode(
            strtolower($validated['email']),
            $validated['code'],
        );

        return response()->json([
            'message' => 'Reset code is valid.',
            'valid' => true,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = strtolower($validated['email']);

        $this->assertValidResetCode($email, $validated['code']);

        $user = $this->appUserByEmail($email);

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => ['Unable to reset password for this account.'],
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $user->tokens()->delete();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json([
            'message' => 'Password has been reset successfully. You can now sign in with your new password.',
        ]);
    }

    private function appUserByEmail(string $email): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->where('role', UserRole::AppUser)
            ->first();
    }

    private function assertValidResetCode(string $email, string $code): void
    {
        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if ($record === null) {
            throw ValidationException::withMessages([
                'code' => ['Invalid or expired reset code.'],
            ]);
        }

        $createdAt = $record->created_at
            ? Carbon::parse($record->created_at)
            : null;

        if ($createdAt === null || $createdAt->lt(now()->subMinutes(self::CODE_EXPIRE_MINUTES))) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            throw ValidationException::withMessages([
                'code' => ['This reset code has expired. Please request a new one.'],
            ]);
        }

        if (! Hash::check($code, $record->token)) {
            throw ValidationException::withMessages([
                'code' => ['Invalid or expired reset code.'],
            ]);
        }
    }
}
