<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Hash;
use Tests\MawkebTestCase;

/** Password changes from the console account page (/merchant/account). */
class PasswordUpdateTest extends MawkebTestCase
{
    public function test_account_page_is_displayed(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->get('/merchant/account')->assertOk()->assertSee($store['owner']->email);
    }

    public function test_password_can_be_updated(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->from('/merchant/account')->put('/merchant/account/password', [
            'current_password' => 'Secret-pass-123', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasNoErrors()->assertRedirect('/merchant/account');

        $this->assertTrue(Hash::check('Brand-new-pass-1', $store['owner']->fresh()->password));
    }

    public function test_correct_current_password_is_required(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->from('/merchant/account')->put('/merchant/account/password', [
            'current_password' => 'wrong-password', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->assertTrue(Hash::check('Secret-pass-123', $store['owner']->fresh()->password));
    }

    public function test_profile_can_be_updated(): void
    {
        $store = $this->makeStore();

        $this->actingAs($store['owner'])->from('/merchant/account')->patch('/merchant/account/profile', ['name' => 'سارة', 'mobile' => '0599 123 456'])
            ->assertSessionHasNoErrors();

        $user = $store['owner']->fresh();
        $this->assertSame('سارة', $user->name);
        $this->assertSame('0599123456', $user->mobile);
    }
}
