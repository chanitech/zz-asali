<?php

namespace Tests\Feature\Livewire;

use App\Livewire\NewsletterForm;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscribes_a_valid_address_in_lower_case_and_confirms(): void
    {
        Livewire::test(NewsletterForm::class)
            ->set('email', '  Amina@Example.COM ')
            ->call('subscribe')
            ->assertHasNoErrors()
            ->assertSet('subscribed', true)
            ->assertSet('email', '')
            ->assertSee("You're on the list", false);

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'amina@example.com', 'unsubscribed_at' => null]);
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_rejects_an_invalid_address_with_a_message_and_stores_nothing(): void
    {
        Livewire::test(NewsletterForm::class)
            ->set('email', 'not-an-email')
            ->call('subscribe')
            ->assertSet('subscribed', false)
            ->assertSee('The email field must be a valid email address.');

        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_requires_an_address(): void
    {
        Livewire::test(NewsletterForm::class)
            ->call('subscribe')
            ->assertSee('The email field is required.');

        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_subscribing_twice_keeps_one_row_and_still_confirms(): void
    {
        Livewire::test(NewsletterForm::class)->set('email', 'amina@example.com')->call('subscribe');

        Livewire::test(NewsletterForm::class)
            ->set('email', 'AMINA@example.com')
            ->call('subscribe')
            ->assertSet('subscribed', true);

        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_subscribing_again_reactivates_an_address_that_had_unsubscribed(): void
    {
        NewsletterSubscriber::create(['email' => 'amina@example.com'])
            ->forceFill(['unsubscribed_at' => now()->subWeek()])->save();

        Livewire::test(NewsletterForm::class)->set('email', 'amina@example.com')->call('subscribe');

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'amina@example.com', 'unsubscribed_at' => null]);
    }

    public function test_pretends_to_succeed_but_stores_nothing_when_the_honeypot_is_filled(): void
    {
        Livewire::test(NewsletterForm::class)
            ->set('email', 'bot@example.com')
            ->set('website', 'https://spam.example')
            ->call('subscribe')
            ->assertSet('subscribed', true);

        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_blocks_a_sixth_attempt_within_a_minute_until_the_window_passes(): void
    {
        $component = Livewire::test(NewsletterForm::class);

        foreach (range(1, 5) as $attempt) {
            $component->set('subscribed', false)->set('email', "reader{$attempt}@example.com")->call('subscribe');
        }

        $component->set('subscribed', false)->set('email', 'reader6@example.com')->call('subscribe')
            ->assertSee('Too many attempts. Please try again in a minute.');
        $this->assertDatabaseCount('newsletter_subscribers', 5);

        $this->travel(61)->seconds();

        $component->call('subscribe')->assertSet('subscribed', true);
        $this->assertDatabaseCount('newsletter_subscribers', 6);
    }
}
