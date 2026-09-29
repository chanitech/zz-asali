<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Services\WishlistService;
use App\View\Composers\ShopComposer;
use App\View\Composers\WishlistComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Scoped: one instance per request, so cart state never leaks between requests.
        $this->app->scoped(CartService::class);
        $this->app->scoped(WishlistService::class);

        // Replace with a real provider's sender when one is chosen.
        $this->app->bind(SmsSender::class, LogSmsSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admins pass every permission check; returning null defers to policies for everyone else.
        Gate::before(fn (User $user) => $user->hasRole(User::ROLE_ADMIN) ? true : null);

        // Surfaces N+1 queries while developing instead of in production.
        Model::preventLazyLoading(! $this->app->isProduction());

        View::composer(
            ['home', 'components.shop-layout', 'components.shop.header', 'components.shop.footer', 'components.shop.hero-slider'],
            ShopComposer::class,
        );

        View::composer(['components.product-card', 'products.show'], WishlistComposer::class);
    }
}
