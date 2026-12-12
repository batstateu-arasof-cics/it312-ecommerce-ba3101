<?php

namespace App\Modules\Shipping\Services;

use App\Contracts\ShippingServiceInterface;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingRate;
use App\Modules\Users\Models\Address;

class ShippingService implements ShippingServiceInterface
{
    /** Used when there is no address or no matching rate. */
    public const DEFAULT_FEE = 150.00;

    public function getShippingFee(?Address $address): float
    {
        if ($address === null) {
            return self::DEFAULT_FEE;
        }

        $provinceFee = ShippingRate::where('province', $address->province)
            ->whereNull('region')
            ->value('fee');

        if ($provinceFee !== null) {
            return (float) $provinceFee;
        }

        $regionFee = ShippingRate::whereNull('province')
            ->where('region', $address->region)
            ->value('fee');

        return $regionFee !== null ? (float) $regionFee : self::DEFAULT_FEE;
    }

    public function getTracking(int $orderId): ?Shipment
    {
        return Shipment::where('order_id', $orderId)->first();
    }
}
