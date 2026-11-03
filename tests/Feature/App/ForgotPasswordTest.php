<?php

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

test('forgot password sends reset code email for app users', function () {
    Mail::fake();

    $user = User::factory()->appUser()->create([
        'email' => 'mobile@baaotourism.test',
        'password' => Hash::make('password'),
    ]);

    postJson('/api/app/forgot-password', [
        'email' => $user->email,
    ])
        ->assertOk()
        ->assertJsonPath(
            'message',
            'A verification code was sent to your email.',
        );

    Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use ($user) {
        return $mail->hasTo($user->email)
            && strlen($mail->code) === 6;
    });

    expect(
        DB::table('password_reset_tokens')->where('email', $user->email)->exists()
    )->toBeTrue();
});

test('forgot password rejects unknown emails', function () {
    Mail::fake();

    postJson('/api/app/forgot-password', [
        'email' => 'missing@baaotourism.test',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    Mail::assertNothingSent();
});

test('forgot password rejects admin accounts', function () {
    Mail::fake();

    User::factory()->admin()->create([
        'email' => 'admin@baaotourism.test',
    ]);

    postJson('/api/app/forgot-password', [
        'email' => 'admin@baaotourism.test',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    Mail::assertNothingSent();
});

test('forgot password rejects google only accounts', function () {
    Mail::fake();

    User::factory()->appUser()->create([
        'email' => 'google@baaotourism.test',
        'password' => null,
        'google_id' => 'google-123',
    ]);

    postJson('/api/app/forgot-password', [
        'email' => 'google@baaotourism.test',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    Mail::assertNothingSent();
});

test('app user can reset password with valid code', function () {
    Mail::fake();

    $user = User::factory()->appUser()->create([
        'email' => 'mobile@baaotourism.test',
        'password' => Hash::make('old-password'),
    ]);

    $code = '123456';

    DB::table('password_reset_tokens')->insert([
        'email' => $user->email,
        'token' => Hash::make($code),
        'created_at' => now(),
    ]);

    postJson('/api/app/verify-reset-code', [
        'email' => $user->email,
        'code' => $code,
    ])
        ->assertOk()
        ->assertJsonPath('valid', true);

    postJson('/api/app/reset-password', [
        'email' => $user->email,
        'code' => $code,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertOk()
        ->assertJsonPath(
            'message',
            'Password has been reset successfully. You can now sign in with your new password.',
        );

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('reset password rejects invalid code', function () {
    $user = User::factory()->appUser()->create([
        'email' => 'mobile@baaotourism.test',
    ]);

    DB::table('password_reset_tokens')->insert([
        'email' => $user->email,
        'token' => Hash::make('123456'),
        'created_at' => now(),
    ]);

    postJson('/api/app/reset-password', [
        'email' => $user->email,
        'code' => '000000',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});
