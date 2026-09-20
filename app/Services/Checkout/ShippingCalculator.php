<?php

namespace App\Services\Checkout;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Support\Collection;

class ShippingCalculator
{
    /**
     * The zone that serves a region. A zone that names the region wins over the catch-all.
     */
    public function zoneFor(?string $region): ?ShippingZone
    {
        $zones = ShippingZone::query()
            ->active()
            ->with(['methods' => fn ($methods) => $methods->where('is_active', true)])
            ->get();

        return $zones->first(fn (ShippingZone $zone) => ! $zone->isCatchAll() && $zone->covers($region))
            ?? $zones->first(fn (ShippingZone $zone) => $zone->isCatchAll());
    }

    /**
     * @return Collection<int, ShippingMethod>
     */
    public function methodsFor(?string $region): Collection
    {
        return $this->zoneFor($region)?->methods ?? new Collection;
    }

    /**
     * The method that becomes free at the lowest spend, for the "free delivery" hint in the cart.
     */
    public function lowestFreeThreshold(): ?ShippingMethod
    {
        return ShippingMethod::query()
            ->active()
            ->whereNotNull('free_over')
            ->whereHas('zone', fn ($zone) => $zone->where('is_active', true))
            ->with('zone')
            ->orderBy('free_over')
            ->first();
    }
}
