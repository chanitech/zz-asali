<?php

namespace App\Http\Controllers\Account;

use App\Actions\Orders\Reorder;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

class ReorderController extends Controller
{
    public function __invoke(Order $order, Reorder $reorder): RedirectResponse
    {
        ['added' => $added, 'skipped' => $skipped] = $reorder->handle($order);

        $message = $added > 0
            ? trans_choice('Added :count item to your cart.|Added :count items to your cart.', $added)
            : __('Nothing could be added to your cart.');

        if ($skipped !== []) {
            $message .= ' '.__('No longer available or out of stock: :items.', ['items' => implode(', ', $skipped)]);
        }

        return redirect()->route('cart.index')->with('status', $message);
    }
}
