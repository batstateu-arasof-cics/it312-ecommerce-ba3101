<?php

namespace App\Modules\Shipping\database\seeders;

use App\Modules\Shipping\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['province' => 'Batangas', 'region' => null, 'fee' => 120],
            ['province' => 'Metro Manila', 'region' => null, 'fee' => 130],
            ['province' => 'Cavite', 'region' => null, 'fee' => 140],
            ['province' => 'Laguna', 'region' => null, 'fee' => 140],
            ['province' => null, 'region' => 'CALABARZON', 'fee' => 160],
        ];

        foreach ($rates as $rate) {
            ShippingRate::updateOrCreate(
                ['province' => $rate['province'], 'region' => $rate['region']],
                ['fee' => $rate['fee']],
            );
        }
    }
}
