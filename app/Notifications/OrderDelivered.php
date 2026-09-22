<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class OrderDelivered extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order {$this->order->number} has been delivered")
            ->greeting("Hi {$this->firstName()},")
            ->line("Your order {$this->order->number} has been delivered. We hope you enjoy it!")
            ->line('If you have an account, you can leave a review from your order page.')
            ->action('View your order', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: order {$this->order->number} has been delivered. Enjoy!";
    }
}
