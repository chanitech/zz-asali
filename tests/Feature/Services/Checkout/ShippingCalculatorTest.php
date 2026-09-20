<?php

namespace Tests\Feature\Services\Checkout;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Services\Checkout\ShippingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ShippingCalculatorTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_a_zone_that_names_the_region_beats_the_catch_all(): void
    {
        $dar = $this->darZone();
        $this->restZone();

        $this->assertTrue((new ShippingCalculator)->zoneFor('Dar es Salaam')->is($dar));
    }

    public function test_matches_region_names_regardless_of_case_and_spacing(): void
    {
        $dar = $this->darZone();

        $this->assertTrue((new ShippingCalculator)->zoneFor('  dar ES salaam ')->is($dar));
    }

    public function test_other_regions_and_a_missing_region_fall_back_to_the_catch_all(): void
    {
        $this->darZone();
        $rest = $this->restZone();

        $this->assertTrue((new ShippingCalculator)->zoneFor('Arusha')->is($rest));
        $this->assertTrue((new ShippingCalculator)->zoneFor(null)->is($rest));
    }

    public function test_there_is_no_zone_when_nothing_covers_the_region(): void
    {
        $this->darZone();

        $this->assertNull((new ShippingCalculator)->zoneFor('Arusha'));
        $this->assertCount(0, (new ShippingCalculator)->methodsFor('Arusha'));
    }

    public function test_ignores_zones_that_are_switched_off(): void
    {
        ShippingZone::factory()->covering('Dar es Salaam')->inactive()->withMethod()->create();
        $rest = $this->restZone();

        $this->assertTrue((new ShippingCalculator)->zoneFor('Dar es Salaam')->is($rest));
    }

    public function test_lists_only_active_methods_in_order(): void
    {
        $zone = ShippingZone::factory()->covering('Dar es Salaam')->create();
        ShippingMethod::factory()->for($zone, 'zone')->create(['name' => 'Second', 'sort_order' => 2]);
        ShippingMethod::factory()->for($zone, 'zone')->create(['name' => 'First', 'sort_order' => 1]);
        ShippingMethod::factory()->for($zone, 'zone')->inactive()->create(['name' => 'Switched off']);

        $names = (new ShippingCalculator)->methodsFor('Dar es Salaam')->pluck('name')->all();

        $this->assertSame(['First', 'Second'], $names);
    }

    public function test_finds_the_method_that_becomes_free_at_the_lowest_spend(): void
    {
        $this->darZone();
        ShippingZone::factory()->withMethod('Bus parcel', 12000, freeOver: 250000)->create();
        ShippingZone::factory()->inactive()->withMethod('Hidden', 0, freeOver: 1000)->create();

        $cheapest = (new ShippingCalculator)->lowestFreeThreshold();

        $this->assertSame('Standard delivery', $cheapest->name);
        $this->assertSame(100000, $cheapest->free_over);
    }

    public function test_reports_no_free_delivery_threshold_when_none_is_set(): void
    {
        $this->restZone();

        $this->assertNull((new ShippingCalculator)->lowestFreeThreshold());
    }
}
