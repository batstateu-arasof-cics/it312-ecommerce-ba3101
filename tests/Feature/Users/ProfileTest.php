<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_or_update_a_profile(): void
    {
        $this->get(route('account.edit'))
            ->assertRedirect(route('login'));

        $this->patch(route('account.update'), [])
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_update_their_name_and_email_without_changing_role_or_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.test',
            'password' => 'original-password',
            'role' => 'customer',
        ]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Original Name')
            ->assertSee('original@example.test');

        $this->patch(route('account.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.test',
            'role' => 'admin',
            'password' => 'unrequested-password-change',
        ])->assertRedirect(route('account.edit'))
            ->assertSessionHas('success', 'Profile updated successfully.');

        $user = $user->fresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertSame('customer', $user->role);
        $this->assertTrue(Hash::check('original-password', $user->password));
    }

    public function test_user_can_keep_their_existing_email(): void
    {
        $user = User::factory()->create(['email' => 'current@example.test']);

        $this->actingAs($user)
            ->patch(route('account.update'), [
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasNoErrors();
    }

    public function test_profile_rejects_invalid_name_and_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.test',
        ]);

        $this->actingAs($user)
            ->from(route('account.edit'))
            ->patch(route('account.update'), [
                'name' => '',
                'email' => 'not-an-email',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Original Name',
            'email' => 'original@example.test',
        ]);
    }

    public function test_profile_rejects_an_email_used_by_another_user(): void
    {
        $user = User::factory()->create(['email' => 'current@example.test']);
        $otherUser = User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($user)
            ->from(route('account.edit'))
            ->patch(route('account.update'), [
                'name' => 'Updated Name',
                'email' => $otherUser->email,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'current@example.test',
        ]);
    }
}
