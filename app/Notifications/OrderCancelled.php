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
            ->subject(__('Order :number was cancelled', ['number' => $this->order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('Your order :number has been cancelled.', ['number' => $this->order->number]));

        if (filled($this->reason)) {
            $mail->line(__($this->reason));
        }

        return $mail
            ->line($this->order->isPaid() ? __('We will refund your payment. Please contact us if you have any questions.') : __('You have not been charged.'))
            ->action(__('Continue shopping'), route('shop.index'));
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: order :number was cancelled.', ['shop' => $this->shopName(), 'number' => $this->order->number]);
    }
}
