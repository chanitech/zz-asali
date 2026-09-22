<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class OrderShipped extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->number} is on its way")
            ->greeting("Hi {$this->firstName()},")
            ->line("Good news: order {$this->order->number} has been sent with {$this->order->shipping_method_name}.")
            ->line('Please keep your phone nearby in case the courier calls.')
            ->action('View your order', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: order {$this->order->number} is on its way. Please keep your phone nearby.";
    }
}
