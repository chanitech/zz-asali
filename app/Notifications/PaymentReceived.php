<?php

namespace App\Notifications;

use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentReceived extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Payment received for order {$this->order->number}")
            ->greeting("Hi {$this->firstName()},")
            ->line('We have received your payment of **'.Money::format($this->order->total)."** for order {$this->order->number}. Thank you!")
            ->line('We will start preparing your order right away and let you know when it ships.')
            ->action('View your order', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: payment of ".Money::format($this->order->total)." received for order {$this->order->number}. Thank you!";
    }
}
