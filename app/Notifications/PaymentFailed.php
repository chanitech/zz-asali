<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class PaymentFailed extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your payment for order {$this->order->number} did not go through")
            ->greeting("Hi {$this->firstName()},")
            ->line("The payment for order {$this->order->number} was not completed, so nothing has been charged.")
            ->line('Your items are being held for a short time. You can try again from your order page.')
            ->action('Try payment again', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: payment for order {$this->order->number} did not go through. Try again: {$this->orderUrl()}";
    }
}
