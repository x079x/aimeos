<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\MawkebTestCase;

/** Public self-registration is closed by owner decision (MAWKEB_PUBLIC_REGISTRATION). */
class RegistrationTest extends MawkebTestCase
{
    public function test_registration_page_explains_that_stores_are_created_by_mawkeb(): void
    {
        $this->get('/ar/default/register')->assertOk()->assertDontSee('name="password_confirmation"', false);
    }

    public function test_registration_post_is_refused_while_registration_is_closed(): void
    {
        $this->post('/ar/default/register', [
            'name' => 'Test', 'email' => 'self-signup@example.test', 'store_name' => 'X', 'store_code' => 'self-signup',
            'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
        ])->assertForbidden();

        $this->assertGuest();
        $this->assertFalse(User::where('email', 'self-signup@example.test')->exists());
    }

    public function test_accounts_created_by_the_platform_are_verified(): void
    {
        $store = $this->makeStore();

        $this->assertTrue($store['owner']->hasVerifiedEmail());
        $this->assertSame($store['siteid'], $store['owner']->siteid);
    }
}
