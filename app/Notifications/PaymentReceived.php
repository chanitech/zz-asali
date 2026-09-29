<?php

namespace App\Notifications;

use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentReceived extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Payment received for order :number', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('We have received your payment of **:amount** for order :number. Thank you!', ['amount' => Money::format($this->order->total), 'number' => $this->order->number]))
            ->line(__('We will start preparing your order right away and let you know when it ships.'))
            ->action(__('View your order'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: payment of :amount received for order :number. Thank you!', ['shop' => $this->shopName(), 'amount' => Money::format($this->order->total), 'number' => $this->order->number]);
    }
}
