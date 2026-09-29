<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class OrderDelivered extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Order :number has been delivered', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('Your order :number has been delivered. We hope you enjoy it!', ['number' => $this->order->number]))
            ->line(__('If you have an account, you can leave a review from your order page.'))
            ->action(__('View your order'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: order :number has been delivered. Enjoy!', ['shop' => $this->shopName(), 'number' => $this->order->number]);
    }
}
