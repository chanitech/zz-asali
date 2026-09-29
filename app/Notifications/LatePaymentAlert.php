<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * A customer paid after their order had already lapsed. Staff must reopen it or refund the money.
 */
class LatePaymentAlert extends OrderNotification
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
        return (new MailMessage)
            ->subject("Action needed: late payment for cancelled order {$this->order->number}")
            ->greeting('Payment received after the order lapsed')
            ->line("{$this->order->customer_name} paid ".Money::format($this->order->total)." for order {$this->order->number}, but the order had already been cancelled and its stock released.")
            ->line('Please contact the customer to refund the payment or place the order again.')
            ->action('Open in the admin', url('/admin'));
    }

    public function toSms(object $notifiable): string
    {
        return '';
    }
}
