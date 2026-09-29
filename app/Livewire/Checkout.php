<?php

namespace App\Livewire;

use App\Actions\Checkout\CheckoutDetails;
use App\Actions\Checkout\PlaceOrder;
use App\Actions\Payments\StartPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\CheckoutException;
use App\Exceptions\PaymentException;
use App\Models\Address;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Payments\GatewayManager;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Pricing\OrderTotals;
use App\Services\Pricing\PriceCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Checkout extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public ?int $addressId = null;

    public string $line1 = '';

    public string $line2 = '';

    public string $city = '';

    public string $region = '';

    public string $postalCode = '';

    public ?int $shippingMethodId = null;

    public string $paymentMethod = '';

    public string $notes = '';

    public bool $saveAddress = true;

    /** @var array<int, string> */
    public array $changes = [];

    public function mount(CartService $cart): mixed
    {
        $this->changes = $cart->reconcile();
        $this->paymentMethod = ($this->paymentMethods[0] ?? null)?->value ?? '';

        if ($cart->summary()->isEmpty()) {
            return $this->redirectRoute('cart.index');
        }

        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = (string) $user->phone;

            $default = $user->addresses()->orderByDesc('is_default')->first();

            if ($default !== null) {
                $this->addressId = $default->id;
                $this->fillFromAddress($default);
            }
        }

        return null;
    }

    public function updatedAddressId(): void
    {
        $address = $this->addressId ? auth()->user()?->addresses()->find($this->addressId) : null;

        if ($address !== null) {
            $this->fillFromAddress($address);
        }
    }

    public function updatedRegion(): void
    {
        $this->shippingMethodId = $this->shippingMethods->first()?->id;
    }

    public function placeOrder(PlaceOrder $placeOrder, CartService $cart): mixed
    {
        $key = 'checkout:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('checkout', __('Too many attempts. Please wait a minute and try again.'));

            return null;
        }

        RateLimiter::hit($key, 60);
        $this->resetErrorBag('checkout');
        $this->validate();

        $summary = $cart->summary();

        if (! $summary->canCheckout()) {
            $this->changes = $cart->reconcile();
            $this->dispatch('cart-updated');
            $this->addError('checkout', __('Some items in your cart changed. Please review your order and try again.'));

            return $cart->summary()->isEmpty() ? $this->redirectRoute('cart.index') : null;
        }

        try {
            $order = $placeOrder->handle($cart->cart(), $this->details(), auth()->user());
        } catch (CheckoutException $e) {
            $this->addError('checkout', $e->getMessage());
            $this->changes = $cart->reconcile();
            $this->dispatch('cart-updated');

            return null;
        }

        $this->dispatch('cart-updated');

        return $this->continueToPayment($order);
    }

    /**
     * Online methods hand the shopper to the provider's page; everything else goes to the order page.
     * If the provider cannot be reached the order is kept, and the shopper can retry from there.
     */
    private function continueToPayment(Order $order): mixed
    {
        $method = $order->payment_method;

        if ($method->isOnline() || $method === PaymentMethod::ManualMobileMoney) {
            try {
                $initiation = app(StartPayment::class)->initiate($order->payments()->latest('id')->firstOrFail());
            } catch (PaymentException $e) {
                session()->flash('payment_error', $e->getMessage());

                return $this->redirectRoute('orders.confirmation', $order);
            }

            if ($initiation->redirectUrl !== null) {
                return $this->redirect($initiation->redirectUrl);
            }
        }

        return $this->redirectRoute('orders.confirmation', $order);
    }

    /**
     * @return Collection<int, Address>
     */
    #[Computed]
    public function addresses(): Collection
    {
        return auth()->user()?->addresses()->orderByDesc('is_default')->get() ?? new Collection;
    }

    #[Computed]
    public function summary(): CartSummary
    {
        return app(CartService::class)->summary();
    }

    /**
     * @return Collection<int, ShippingMethod>
     */
    #[Computed]
    public function shippingMethods(): Collection
    {
        return app(ShippingCalculator::class)->methodsFor($this->region ?: null);
    }

    #[Computed]
    public function selectedMethod(): ?ShippingMethod
    {
        return $this->shippingMethods->firstWhere('id', $this->shippingMethodId);
    }

    /** Null until a delivery method is chosen, because the total is not final before then. */
    #[Computed]
    public function totals(): ?OrderTotals
    {
        $summary = $this->summary;
        $method = $this->selectedMethod;

        if ($method === null) {
            return null;
        }

        return app(PriceCalculator::class)->totals($summary->subtotal, $summary->discount, $method->costFor($summary->discountedSubtotal()));
    }

    /**
     * @return array<int, PaymentMethod>
     */
    #[Computed]
    public function paymentMethods(): array
    {
        return app(GatewayManager::class)->enabledMethods();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['required', Rule::in(config('shop.regions'))],
            'postalCode' => ['nullable', 'string', 'max:20'],
            'shippingMethodId' => ['required', 'integer'],
            'paymentMethod' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, $this->paymentMethods))],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number, like +255 712 345 678.'),
            'region.required' => __('Choose your region.'),
            'region.in' => __('Choose your region from the list.'),
            'shippingMethodId.required' => __('Choose a delivery option.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'email' => __('email'),
            'phone' => __('phone'),
            'line1' => __('address'),
            'line2' => __('address line 2'),
            'city' => __('city'),
            'region' => __('region'),
            'postalCode' => __('postal code'),
            'shippingMethodId' => __('delivery option'),
            'paymentMethod' => __('payment method'),
            'notes' => __('notes'),
        ];
    }

    private function details(): CheckoutDetails
    {
        return new CheckoutDetails(
            name: trim($this->name),
            email: trim($this->email),
            phone: trim($this->phone),
            line1: trim($this->line1),
            line2: filled($this->line2) ? trim($this->line2) : null,
            city: trim($this->city),
            region: $this->region,
            postalCode: filled($this->postalCode) ? trim($this->postalCode) : null,
            shippingMethodId: (int) $this->shippingMethodId,
            paymentMethod: PaymentMethod::from($this->paymentMethod),
            notes: filled($this->notes) ? trim($this->notes) : null,
            saveAddress: $this->saveAddress && $this->addressId === null,
        );
    }

    private function fillFromAddress(Address $address): void
    {
        $this->name = $address->recipient_name;
        $this->phone = $address->phone;
        $this->line1 = $address->line1;
        $this->line2 = (string) $address->line2;
        $this->city = $address->city;
        $this->region = (string) $address->region;
        $this->postalCode = (string) $address->postal_code;
        $this->shippingMethodId = $this->shippingMethods->first()?->id;
    }

    public function render(): View
    {
        return view('livewire.checkout')->layout('components.shop-layout', ['title' => __('Checkout'), 'noindex' => true]);
    }
}
