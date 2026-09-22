<?php

namespace App\Notifications;

use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

class OrderRefunded extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Refund for order {$this->order->number}")
            ->greeting("Hi {$this->firstName()},")
            ->line('We have refunded **'.Money::format($this->order->total)."** for order {$this->order->number}.")
            ->line('Depending on your payment method, it can take a few days to show on your statement.')
            ->action('View your order', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: refund of ".Money::format($this->order->total)." issued for order {$this->order->number}.";
    }
}
