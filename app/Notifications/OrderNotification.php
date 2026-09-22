<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Base for the emails and texts sent about an order. They queue after the database commit, so a
 * worker never reads an order before the change it is announcing has been saved.
 */
abstract class OrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return config('services.sms.enabled') ? ['mail', SmsChannel::class] : ['mail'];
    }

    /** A short text for the customer's phone. */
    abstract public function toSms(object $notifiable): string;

    protected function shopName(): string
    {
        return (string) Setting::value('shop.name', config('app.name'));
    }

    protected function firstName(): string
    {
        return Str::before(trim($this->order->customer_name), ' ');
    }

    protected function orderUrl(): string
    {
        return route('orders.confirmation', $this->order);
    }
}
