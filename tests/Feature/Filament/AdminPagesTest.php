<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\ShippingZones\ShippingZoneResource;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_page_opens_for_an_administrator(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::role(User::ROLE_ADMIN)->firstOrFail());
        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $urls = collect($panel->getPages())->map(fn (string $page): string => $page::getUrl());

        foreach ($panel->getResources() as $resource) {
            $record = $resource::getEloquentQuery()->first();

            foreach (array_keys($resource::getPages()) as $page) {
                $needsRecord = in_array($page, ['edit', 'view'], true);

                if (! $needsRecord || $record) {
                    $urls->push($resource::getUrl($page, $needsRecord ? ['record' => $record] : []));
                }
            }
        }

        $failures = $urls->mapWithKeys(fn (string $url): array => [$url => $this->get($url)->status()])
            ->reject(fn (int $status): bool => $status === 200);

        $this->assertGreaterThan(30, $urls->count());
        $this->assertSame([], $failures->all());
    }

    public function test_an_order_shows_the_full_delivery_address_in_reading_order(): void
    {
        $this->seed(RoleSeeder::class);
        $order = Order::factory()->create(['shipping_address' => [
            'recipient_name' => 'Amina Juma', 'phone' => '255712345678', 'line1' => 'Plot 12, Mikocheni B',
            'line2' => null, 'city' => 'Kinondoni', 'region' => 'Dar es Salaam',
        ]]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(OrderResource::getUrl('view', ['record' => $order]))
            ->assertSeeText('Amina Juma, Plot 12, Mikocheni B, Kinondoni, Dar es Salaam');
    }

    public function test_delivery_zones_list_their_regions_or_say_they_cover_the_rest(): void
    {
        $this->seed(RoleSeeder::class);
        ShippingZone::create(['name' => 'Coast', 'regions' => ['Pwani', 'Tanga'], 'is_active' => true]);
        ShippingZone::create(['name' => 'Upcountry', 'regions' => null, 'is_active' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(ShippingZoneResource::getUrl('index'))
            ->assertSeeText('Pwani, Tanga')
            ->assertSeeText('Everywhere else');
    }
}
