<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product, ReviewEligibility $eligibility): View
    {
        $user = auth()->user();

        $product->load('category');

        // Staff may preview products that are switched off; everyone else gets a 404.
        abort_unless($product->isPublished() || $user?->can('products.manage'), 404);

        $product->load([
            'media',
            'variants' => fn ($variants) => $variants->where('is_active', true),
            'attributeValues.attribute',
        ]);

        $whatsapp = preg_replace('/\D/', '', (string) Setting::value('contact.whatsapp', config('shop.whatsapp_number')));

        return view('products.show', [
            'product' => $product,
            'reviewState' => match (true) {
                $user === null => 'guest',
                $eligibility->alreadyReviewed($user, $product) => 'reviewed',
                $eligibility->orderFor($user, $product) !== null => 'can',
                default => 'ineligible',
            },
            'whatsappUrl' => $whatsapp ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode(__("Hello! I'd like to ask about :name.", ['name' => $product->tr('name')])) : null,
            'reviews' => $product->reviews()->approved()->with('user:id,name')->latest()->limit(10)->get(),
            'ratingBreakdown' => $product->reviews()->approved()
                ->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating'),
            'related' => Product::query()->active()->visibleTo($user)->forCards()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->orderByDesc('is_featured')->orderByDesc('units_sold')
                ->limit(4)->get(),
        ]);
    }
}
