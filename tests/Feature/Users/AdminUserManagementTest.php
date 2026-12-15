<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_user_list_and_change_customer_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertSee($customer->email);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $customer), ['role' => 'admin'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'role' => 'admin']);
    }

    public function test_non_admin_cannot_view_or_change_user_roles(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.users.update-role', $otherCustomer), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherCustomer->id, 'role' => 'customer']);
    }

    public function test_admin_cannot_demote_themselves_or_the_last_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $admin), ['role' => 'customer'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_admin_cannot_assign_an_unsupported_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $customer), ['role' => 'superuser'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'role' => 'customer']);
    }
}
