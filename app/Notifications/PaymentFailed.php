<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

class PaymentFailed extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your payment for order :number did not go through', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('The payment for order :number was not completed, so nothing has been charged.', ['number' => $this->order->number]))
            ->line(__('Your items are being held for a short time. You can try again from your order page.'))
            ->action(__('Try payment again'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: payment for order :number did not go through. Try again: :url', ['shop' => $this->shopName(), 'number' => $this->order->number, 'url' => $this->orderUrl()]);
    }
}
