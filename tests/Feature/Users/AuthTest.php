<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_is_logged_in(): void
    {
        $this->post(route('register'), [
            'name' => 'New Customer',
            'email' => 'new-customer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHas('success');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'New Customer',
            'email' => 'new-customer@example.com',
            'role' => 'customer',
        ]);
        $this->assertTrue(Hash::check('password123', User::where('email', 'new-customer@example.com')->firstOrFail()->password));
    }

    public function test_existing_customer_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'login-customer@example.com',
            'password' => 'password123',
        ]);

        $this->post(route('login'), [
            'email' => 'login-customer@example.com',
            'password' => 'password123',
        ])
            ->assertRedirect(route('catalog.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_is_rejected(): void
    {
        User::factory()->create(['email' => 'login-customer@example.com']);

        $this->post(route('login'), [
            'email' => 'login-customer@example.com',
            'password' => 'incorrect-password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email_and_mismatched_passwords(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->post(route('register'), [
            'name' => 'New Customer',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(1, User::where('email', 'existing@example.com')->count());
        $this->assertGuest();
    }
}
