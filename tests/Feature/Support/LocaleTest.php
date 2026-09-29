<?php

namespace Tests\Feature\Support;

use App\Models\Setting;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/admin', true])]
    #[TestWith(['/admin/orders/5', true])]
    #[TestWith(['/administrators', false])]
    #[TestWith(['/shop', false])]
    public function test_recognises_admin_pages_by_path(string $path, bool $isAdmin): void
    {
        $this->assertSame($isAdmin, Locale::isAdminArea(Request::create($path)));
    }

    #[TestWith(['http://honeypro.test/admin/products/3/edit', true])]
    #[TestWith(['http://honeypro.test/checkout', false])]
    public function test_recognises_livewire_requests_by_the_page_they_came_from(string $referer, bool $isAdmin): void
    {
        $request = Request::create('/livewire/update', 'POST', server: ['HTTP_X_LIVEWIRE' => '1', 'HTTP_REFERER' => $referer]);

        $this->assertSame($isAdmin, Locale::isAdminArea($request));
    }

    public function test_orders_placed_from_the_admin_area_use_the_shop_default_language(): void
    {
        Setting::put('shop.default_locale', 'sw');
        $this->app->instance('request', Request::create('/admin/orders/create'));
        app()->setLocale('en');

        $this->assertSame('sw', Locale::forCustomer());
    }

    public function test_orders_placed_on_the_storefront_use_the_shoppers_language(): void
    {
        $this->app->instance('request', Request::create('/checkout'));
        app()->setLocale('sw');

        $this->assertSame('sw', Locale::forCustomer());
    }
}
