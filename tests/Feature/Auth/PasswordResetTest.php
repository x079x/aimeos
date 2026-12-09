<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\MawkebTestCase;

/** Reset tokens are still issued by Laravel (delivery is faked here; no real e-mail is sent). */
class PasswordResetTest extends MawkebTestCase
{
    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $this->get('/ar/default/forgot-password')->assertOk();
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/ar/default/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token_only(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/ar/default/forgot-password', ['email' => $user->email]);

        $this->post('/ar/default/reset-password', [
            'token' => 'not-a-real-token', 'email' => $user->email, 'password' => 'New-pass-12345', 'password_confirmation' => 'New-pass-12345',
        ])->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('New-pass-12345', $user->fresh()->password));

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get('/ar/default/reset-password/'.$notification->token)->assertOk();
            $this->post('/ar/default/reset-password', [
                'token' => $notification->token, 'email' => $user->email,
                'password' => 'New-pass-12345', 'password_confirmation' => 'New-pass-12345',
            ])->assertSessionHasNoErrors();

            return true;
        });
        $this->assertTrue(Hash::check('New-pass-12345', $user->fresh()->password));
    }
}
