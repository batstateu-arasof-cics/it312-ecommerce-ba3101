<?php

namespace Tests\Feature\Users;

use App\Models\User;
use App\Modules\Users\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_log_in_to_use_the_address_book(): void
    {
        $this->get(route('account.addresses.index'))->assertRedirect(route('login'));
        $this->post(route('account.addresses.store'), $this->addressData())->assertRedirect(route('login'));
    }

    public function test_first_address_becomes_default_and_new_default_replaces_the_old_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.addresses.index'))
            ->assertOk()
            ->assertSee('Address book');
        $this->actingAs($user)
            ->get(route('account.addresses.create'))
            ->assertOk()
            ->assertSee('Recipient name');

        $this->actingAs($user)
            ->post(route('account.addresses.store'), $this->addressData())
            ->assertRedirect(route('account.addresses.index'));

        $first = $user->addresses()->firstOrFail();
        $this->assertTrue($first->is_default);

        $this->actingAs($user)
            ->post(route('account.addresses.store'), $this->addressData([
                'recipient' => 'Second Recipient',
                'street' => 'Second Street',
            ]))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertTrue($first->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());

        $second = $user->addresses()->where('recipient', 'Second Recipient')->firstOrFail();
        $this->actingAs($user)
            ->patch(route('account.addresses.default', $second))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public function test_user_can_edit_an_address_and_set_it_as_default(): void
    {
        $user = User::factory()->create();
        $default = $this->createAddress($user, ['is_default' => true]);
        $address = $this->createAddress($user, [
            'recipient' => 'Old Recipient',
            'is_default' => false,
        ]);

        $this->actingAs($user)
            ->get(route('account.addresses.edit', $address))
            ->assertOk()
            ->assertSee('Old Recipient');

        $this->actingAs($user)
            ->put(route('account.addresses.update', $address), $this->addressData([
                'recipient' => 'Updated Recipient',
                'is_default' => '1',
            ]))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'recipient' => 'Updated Recipient',
            'is_default' => true,
        ]);
        $this->assertFalse($default->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public function test_deleting_the_default_promotes_the_most_recent_remaining_address(): void
    {
        $user = User::factory()->create();
        $default = $this->createAddress($user, ['is_default' => true]);
        $this->createAddress($user, ['recipient' => 'Older non-default']);
        $newest = $this->createAddress($user, ['recipient' => 'Newest non-default']);

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $default))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseMissing('addresses', ['id' => $default->id]);
        $this->assertTrue($newest->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public function test_user_cannot_view_or_change_another_users_address(): void
    {
        $user = User::factory()->create();
        $otherUserAddress = $this->createAddress(User::factory()->create(), ['is_default' => true]);

        $this->actingAs($user)
            ->get(route('account.addresses.edit', $otherUserAddress))
            ->assertNotFound();

        $this->actingAs($user)
            ->put(route('account.addresses.update', $otherUserAddress), $this->addressData())
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('account.addresses.default', $otherUserAddress))
            ->assertNotFound();

        $this->actingAs($user)
            ->delete(route('account.addresses.destroy', $otherUserAddress))
            ->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $otherUserAddress->id]);
    }

    public function test_address_fields_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.addresses.store'), $this->addressData([
                'recipient' => '',
                'phone' => str_repeat('1', 21),
                'city' => '',
                'postal_code' => str_repeat('1', 11),
            ]))
            ->assertSessionHasErrors(['recipient', 'phone', 'city', 'postal_code']);

        $this->assertDatabaseCount('addresses', 0);
    }

    private function createAddress(User $user, array $overrides = []): Address
    {
        return $user->addresses()->create($this->addressData($overrides));
    }

    private function addressData(array $overrides = []): array
    {
        return array_merge([
            'recipient' => 'Jewel Almeria',
            'phone' => '09171234567',
            'street' => '1 Main Street',
            'barangay' => 'Barangay One',
            'city' => 'Batangas City',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4200',
            'is_default' => false,
        ], $overrides);
    }
}
