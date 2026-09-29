<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class OrderShipped extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Order :number is on its way', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('Good news: order :number has been sent with :method.', ['number' => $this->order->number, 'method' => $this->order->shipping_method_name]))
            ->line(__('Please keep your phone nearby in case the courier calls.'))
            ->action(__('View your order'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: order :number is on its way. Please keep your phone nearby.', ['shop' => $this->shopName(), 'number' => $this->order->number]);
    }
}
