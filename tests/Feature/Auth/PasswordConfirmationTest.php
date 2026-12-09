<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\MawkebTestCase;

class PasswordConfirmationTest extends MawkebTestCase
{
    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $this->actingAs(User::factory()->create())->get('/ar/default/confirm-password')->assertOk();
    }

    public function test_password_can_be_confirmed(): void
    {
        $this->actingAs(User::factory()->create())->post('/ar/default/confirm-password', ['password' => 'password'])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $this->actingAs(User::factory()->create())->post('/ar/default/confirm-password', ['password' => 'wrong-password'])
            ->assertSessionHasErrors();
    }
}
