<?php

namespace App\Notifications;

use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

class OrderRefunded extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Refund for order :number', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('We have refunded **:amount** for order :number.', ['amount' => Money::format($this->order->total), 'number' => $this->order->number]))
            ->line(__('Depending on your payment method, it can take a few days to show on your statement.'))
            ->action(__('View your order'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: refund of :amount issued for order :number.', ['shop' => $this->shopName(), 'amount' => Money::format($this->order->total), 'number' => $this->order->number]);
    }
}
