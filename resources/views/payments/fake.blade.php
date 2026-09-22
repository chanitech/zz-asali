<x-shop-layout title="Test payment" :noindex="true">
    <div class="mx-auto max-w-lg px-4 py-14 sm:px-6">
        <p class="rounded-2xl bg-honey-100 px-4 py-3 text-sm font-medium text-honey-800" role="note">
            This is the fake payment provider, for development only. It never appears in production.
        </p>

        <div class="mt-6 rounded-3xl bg-white p-8 shadow-card">
            <h1 class="text-3xl font-semibold">Pay {{ \App\Support\Money::format($payment->amount, $payment->currency) }}</h1>
            <p class="mt-2 text-ink-700">Order {{ $order->number }} · {{ $payment->method?->getLabel() }}</p>

            <form method="POST" action="{{ route('payments.fake.complete', $payment->reference) }}" class="mt-8 grid gap-3">
                @csrf
                <x-button type="submit" size="lg" name="outcome" value="paid">Pay successfully</x-button>
                <x-button type="submit" size="lg" variant="secondary" name="outcome" value="failed">Fail the payment</x-button>
            </form>
        </div>
    </div>
</x-shop-layout>
