<?php

namespace Tests\Feature\Auth;

use Tests\MawkebTestCase;

class AuthenticationTest extends MawkebTestCase
{
    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/ar/default/login')->assertOk();
    }

    public function test_merchant_logs_in_and_lands_on_the_dashboard(): void
    {
        $store = $this->makeStore();

        $response = $this->post('/ar/default/login', ['email' => $store['owner']->email, 'password' => 'Secret-pass-123']);

        $this->assertAuthenticatedAs($store['owner']);
        $response->assertRedirect(route('mawkeb.dashboard'));
        $this->get(route('mawkeb.dashboard'))->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $store = $this->makeStore();

        $this->post('/ar/default/login', ['email' => $store['owner']->email, 'password' => 'wrong-password']);

        $this->assertGuest();
    }

    public function test_console_requires_login(): void
    {
        $this->get('/merchant/orders')->assertRedirect();
        $this->assertGuest();
    }

    public function test_disabled_staff_cannot_use_the_console(): void
    {
        $store = $this->makeStore();
        $staff = $this->makeStaff($store, 'orders');
        $staff->forceFill(['mawkeb_disabled_at' => now()])->save();

        $this->actingAs($staff)->get('/merchant/orders')->assertForbidden();
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->post('/ar/default/logout');

        $this->assertGuest();
    }
}
