<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\Reviews\ReviewEligibility;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order, ReviewEligibility $eligibility): View
    {
        $order->load(['items.product:id,slug', 'statusHistory', 'payments']);
        $user = $request->user();

        $received = in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true);
        $reviewed = $received
            ? Review::query()->where('user_id', $user->id)->whereIn('product_id', $order->items->pluck('product_id'))->pluck('status', 'product_id')
            : collect();

        return view('account.orders.show', [
            'order' => $order,
            'received' => $received,
            'reviewed' => $reviewed,
            'canCancel' => $user->can('cancel', $order),
        ]);
    }
}
