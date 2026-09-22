<?php

namespace App\View\Composers;

use App\Services\WishlistService;
use Illuminate\View\View;

class WishlistComposer
{
    public function __construct(private readonly WishlistService $wishlist) {}

    public function compose(View $view): void
    {
        $view->with('wishlistIds', $this->wishlist->ids());
    }
}
