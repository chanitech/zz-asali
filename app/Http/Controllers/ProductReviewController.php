<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Product;
use App\Models\Review;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductReviewController extends Controller
{
    public function create(Request $request, Product $product): View
    {
        Gate::authorize('create', [Review::class, $product]);

        return view('reviews.create', ['product' => $product]);
    }

    public function store(StoreReviewRequest $request, Product $product, ReviewEligibility $eligibility): RedirectResponse
    {
        $order = $eligibility->orderFor($request->user(), $product);

        $review = new Review($request->validated() + ['product_id' => $product->id, 'user_id' => $request->user()->id, 'order_id' => $order->id]);
        $review->is_verified_purchase = true;
        $review->save();

        return redirect()->route('account.reviews.index')->with('status', __('Thank you! Your review will appear once we have approved it.'));
    }
}
