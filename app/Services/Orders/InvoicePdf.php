<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Http\Response;

class InvoicePdf
{
    public function render(Order $order): DomPdf
    {
        $order->loadMissing('items');

        return Pdf::loadView('invoices.order', [
            'order' => $order,
            'shop' => [
                'name' => Setting::value('shop.name', config('app.name')),
                'address' => Setting::value('contact.address'),
                'phone' => Setting::value('contact.phone'),
                'email' => Setting::value('contact.email'),
            ],
        ])->setPaper('a4');
    }

    public function download(Order $order): Response
    {
        return $this->render($order)->download('invoice-'.$order->number.'.pdf');
    }

    /**
     * A picking/delivery slip: items and the delivery address, no prices or payment details.
     * For warehouse staff and couriers, who have no business seeing what the customer paid.
     */
    public function renderPackingSlip(Order $order): DomPdf
    {
        $order->loadMissing('items');

        return Pdf::loadView('invoices.packing-slip', [
            'order' => $order,
            'shop' => ['name' => Setting::value('shop.name', config('app.name'))],
        ])->setPaper('a4');
    }

    public function downloadPackingSlip(Order $order): Response
    {
        return $this->renderPackingSlip($order)->download('packing-slip-'.$order->number.'.pdf');
    }
}
