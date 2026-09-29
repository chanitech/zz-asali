<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the shop a new order arrived. Sent to the shop's own email, never as a text.
 */
class NewOrderAlert extends OrderNotification
{
    public function __construct(Order $order)
    {
        parent::__construct($order);

        // Staff read English, whatever language the customer shopped in.
        $this->locale('en');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items');

        $mail = (new MailMessage)
            ->subject("New order {$order->number}: ".Money::format($order->total))
            ->greeting('New order received')
            ->line("**{$order->customer_name}** ({$order->customer_phone}) ordered:");

        foreach ($order->items as $item) {
            $mail->line("{$item->quantity} × {$item->product_name} ({$item->variant_label})");
        }

        return $mail
            ->line('Payment: '.($order->payment_method?->getLabel() ?? 'n/a').' · Total '.Money::format($order->total))
            ->action('Open in the admin', url('/admin'));
    }

    public function toSms(object $notifiable): string
    {
        return '';
    }
}
