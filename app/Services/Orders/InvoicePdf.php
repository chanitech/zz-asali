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
}
