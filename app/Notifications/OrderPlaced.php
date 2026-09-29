<?php

namespace App\Notifications;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Notifications\Messages\MailMessage;

class OrderPlaced extends OrderNotification
{
    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items', 'payments');
        $address = $order->shipping_address;

        $mail = (new MailMessage)
            ->subject(__("We've received your order :number", ['number' => $order->number]))
            ->greeting(__('Hi :name,', ['name' => $this->firstName()]))
            ->line(__('Thank you for your order with :shop. Your order number is **:number**. Here is what you ordered:', ['shop' => $this->shopName(), 'number' => $order->number]));

        foreach ($order->items as $item) {
            $mail->line("{$item->quantity} × {$item->product_name} ({$item->variant_label}): ".Money::format($item->line_total));
        }

        $mail->line(__('Delivery (:method)', ['method' => $order->shipping_method_name]).': '.($order->shipping_total === 0 ? __('Free') : Money::format($order->shipping_total)))
            ->line('**'.__('Total: :amount', ['amount' => Money::format($order->total)]).'**')
            ->line('**'.__('Delivering to:').'** '.implode(', ', array_filter([$address['recipient_name'], $address['line1'], $address['line2'] ?? null, $address['city'], $address['region']])))
            ->line($this->paymentGuidance());

        return $mail->action(__('View your order'), $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return __(':shop: order :number received. Total :amount.', ['shop' => $this->shopName(), 'number' => $this->order->number, 'amount' => Money::format($this->order->total)]).' '.$this->paymentGuidance();
    }

    private function paymentGuidance(): string
    {
        return match ($this->order->payment_method) {
            PaymentMethod::CashOnDelivery => __('Please have the cash ready when your order arrives.'),
            PaymentMethod::ManualMobileMoney => $this->order->payments->last()?->payload['instructions'] ?? __('Please send your mobile money payment so we can confirm your order.'),
            default => __('Complete your payment on the secure payment page to confirm your order.'),
        };
    }
}
