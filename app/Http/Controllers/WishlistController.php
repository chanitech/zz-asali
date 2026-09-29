<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.wishlist', [
            'products' => $user->wishlist()->active()->visibleTo($user)->forCards()->latest('wishlists.created_at')->paginate(12),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $product->load('category');
        abort_unless($product->isPublished(), 404);

        $request->user()->wishlist()->syncWithoutDetaching([$product->id]);

        return back()->with('status', __(':name was added to your wishlist.', ['name' => $product->tr('name')]));
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlist()->detach($product->id);

        return back()->with('status', __(':name was removed from your wishlist.', ['name' => $product->tr('name')]));
    }
}
