<?php

namespace Tests\Feature\Users;

use App\Models\User;
use App\Modules\Users\Models\Address;
use App\Modules\Users\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_default_address_prefers_the_marked_address(): void
    {
        $user = User::factory()->create();
        $default = $this->createAddress($user, ['is_default' => true]);
        $this->createAddress($user, ['is_default' => false]);

        $address = (new UserService)->getDefaultAddress($user->id);

        $this->assertSame($default->id, $address?->id);
    }

    public function test_get_default_address_falls_back_to_the_most_recent_address(): void
    {
        $user = User::factory()->create();
        $this->createAddress($user, ['recipient' => 'Older address']);
        $newest = $this->createAddress($user, ['recipient' => 'Newest address']);

        $address = (new UserService)->getDefaultAddress($user->id);

        $this->assertSame($newest->id, $address?->id);
    }

    public function test_get_default_address_returns_null_when_user_has_no_addresses(): void
    {
        $user = User::factory()->create();

        $this->assertNull((new UserService)->getDefaultAddress($user->id));
    }

    private function createAddress(User $user, array $overrides = []): Address
    {
        return $user->addresses()->create(array_merge([
            'recipient' => 'Jewel Almeria',
            'phone' => '09171234567',
            'street' => '1 Main Street',
            'barangay' => 'Barangay One',
            'city' => 'Batangas City',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
            'postal_code' => '4200',
            'is_default' => false,
        ], $overrides));
    }
}
