<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Orders\InvoicePdf;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    /**
     * Serves the invoice PDF. Reached from the customer's account, or by the order's private link.
     */
    public function __invoke(Order $order, InvoicePdf $invoices): Response
    {
        return $invoices->download($order);
    }
}
