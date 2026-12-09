<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\MawkebTestCase;

/** E-mail delivery is off, but signed verification links must still be validated strictly. */
class EmailVerificationTest extends MawkebTestCase
{
    public function test_verified_users_skip_the_verification_screen(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->get('/ar/default/verify-email')->assertRedirect(route('mawkeb.dashboard'));
    }

    public function test_unverified_user_sees_the_verification_screen(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->get('/ar/default/verify-email')->assertOk();
    }

    public function test_email_can_be_verified_with_a_valid_signed_link(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        Event::fake();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'locale' => 'ar', 'site' => 'default', 'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $response = $this->actingAs($user)->get($url);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('mawkeb.dashboard', ['verified' => 1]));
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'locale' => 'ar', 'site' => 'default', 'id' => $user->id, 'hash' => sha1('wrong-email'),
        ]);
        $this->actingAs($user)->get($url);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
