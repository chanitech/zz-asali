<?php

namespace App\Http\Controllers\Account;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderCancellationController extends Controller
{
    /**
     * The order's own customer cancelling it. The route's "can:cancel" check has already confirmed
     * it is theirs and still unpaid and unprocessed.
     */
    public function store(Request $request, Order $order, TransitionOrder $transition): RedirectResponse
    {
        $transition->handle($order, OrderStatus::Cancelled, $request->user(), 'Cancelled by the customer');

        return redirect()->route('account.orders.show', $order)->with('status', __('Order :number was cancelled.', ['number' => $order->number]));
    }
}
