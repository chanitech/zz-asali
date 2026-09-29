<?php

namespace App\Livewire;

use App\Models\NewsletterSubscriber;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class NewsletterForm extends Component
{
    public string $email = '';

    /** Honeypot: real visitors never see or fill this field. */
    public string $website = '';

    public bool $subscribed = false;

    public function subscribe(): void
    {
        $key = 'newsletter:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Please try again in a minute.'));

            return;
        }

        RateLimiter::hit($key, 60);

        $this->email = trim($this->email);

        $this->validate(['email' => ['required', 'email:rfc', 'max:255']]);

        // Bots that fill the honeypot are told it worked and nothing is stored.
        if ($this->website === '') {
            $subscriber = NewsletterSubscriber::firstOrCreate(['email' => mb_strtolower($this->email)]);

            if ($subscriber->unsubscribed_at !== null) {
                $subscriber->forceFill(['unsubscribed_at' => null])->save();
            }
        }

        $this->subscribed = true;
        $this->reset('email', 'website');
    }

    public function render(): View
    {
        return view('livewire.newsletter-form');
    }
}
