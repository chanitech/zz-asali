<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        if (ShippingZone::query()->doesntExist()) {
            $dar = ShippingZone::create(['name' => 'Dar es Salaam', 'regions' => ['Dar es Salaam'], 'sort_order' => 1]);
            $dar->methods()->createMany([
                ['name' => 'Standard delivery', 'delivery_estimate' => 'Same or next day', 'rate' => 5000, 'free_over' => 100000, 'sort_order' => 1],
                ['name' => 'Express delivery', 'delivery_estimate' => 'Within 3 hours', 'rate' => 10000, 'free_over' => null, 'sort_order' => 2],
                ['name' => 'Pick up at our shop', 'delivery_estimate' => 'Ready in 1 hour', 'rate' => 0, 'free_over' => null, 'sort_order' => 3],
            ]);

            // No regions listed: covers everywhere the zones above do not.
            $rest = ShippingZone::create(['name' => 'Rest of Tanzania', 'regions' => null, 'sort_order' => 2]);
            $rest->methods()->createMany([
                ['name' => 'Bus parcel', 'delivery_estimate' => '2–4 days', 'rate' => 12000, 'free_over' => 250000, 'sort_order' => 1],
                ['name' => 'Courier', 'delivery_estimate' => '1–2 days', 'rate' => 20000, 'free_over' => null, 'sort_order' => 2],
            ]);
        }

        Coupon::firstOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off your first order',
            'type' => 'percent', 'value' => 10, 'min_subtotal' => 20000, 'max_discount' => 15000, 'per_user_limit' => 1,
        ]);

        Coupon::firstOrCreate(['code' => 'ASALI5000'], [
            'description' => 'TSh 5,000 off orders over TSh 50,000',
            'type' => 'fixed', 'value' => 5000, 'min_subtotal' => 50000,
        ]);
    }
}
