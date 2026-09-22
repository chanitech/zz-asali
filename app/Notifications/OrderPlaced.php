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
            ->subject("We've received your order {$order->number}")
            ->greeting("Hi {$this->firstName()},")
            ->line("Thank you for your order with {$this->shopName()}. Your order number is **{$order->number}**. Here is what you ordered:");

        foreach ($order->items as $item) {
            $mail->line("{$item->quantity} × {$item->product_name} ({$item->variant_label}): ".Money::format($item->line_total));
        }

        $mail->line('Delivery ('.$order->shipping_method_name.'): '.($order->shipping_total === 0 ? 'Free' : Money::format($order->shipping_total)))
            ->line('**Total: '.Money::format($order->total).'**')
            ->line('**Delivering to:** '.implode(', ', array_filter([$address['recipient_name'], $address['line1'], $address['line2'] ?? null, $address['city'], $address['region']])))
            ->line($this->paymentGuidance());

        return $mail->action('View your order', $this->orderUrl());
    }

    public function toSms(object $notifiable): string
    {
        return "{$this->shopName()}: order {$this->order->number} received. Total ".Money::format($this->order->total).'. '.$this->paymentGuidance();
    }

    private function paymentGuidance(): string
    {
        return match ($this->order->payment_method) {
            PaymentMethod::CashOnDelivery => 'Please have the cash ready when your order arrives.',
            PaymentMethod::ManualMobileMoney => $this->order->payments->last()?->payload['instructions'] ?? 'Please send your mobile money payment so we can confirm your order.',
            default => 'Complete your payment on the secure payment page to confirm your order.',
        };
    }
}
