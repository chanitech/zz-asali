<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;

class OrderCancelled extends OrderNotification
{
    public function __construct(Order $order, public ?string $reason = null)
    {
        parent::__construct($order);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Order {$this->order->number} was cancelled")
            ->greeting("Hi {$this->firstName()},")
            ->line("Your order {$this->order->number} has been cancelled.");

        if (filled($this->reason)) {
            $mail->line($this->reason);
        }

        return $mail
            ->line($this->order->isPaid() ? 'We will refund your payment. Please contact us if you have any questions.' : 'You have not been charged.')
            ->action('Continue shopping', route('shop.index'));
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: order {$this->order->number} was cancelled.";
    }
}
