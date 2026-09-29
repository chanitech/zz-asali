<x-account.layout :title="__('Saved addresses')">
    <x-button :href="route('account.addresses.create')">{{ __('Add an address') }}</x-button>

    @if ($addresses->isEmpty())
        <p class="mt-6 rounded-3xl bg-white p-8 text-center text-ink-600 shadow-card">{{ __('No saved addresses yet. Add one to check out faster.') }}</p>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($addresses as $address)
                <li class="flex flex-col rounded-3xl bg-white p-6 shadow-card">
                    <p class="flex items-center gap-2 font-semibold">{{ $address->label ?: $address->city }} @if ($address->is_default)<x-badge tone="honey">{{ __('Default') }}</x-badge>@endif</p>
                    <address class="mt-2 flex-1 not-italic text-ink-700">
                        {{ $address->recipient_name }}<br>{{ $address->line1 }}<br>
                        @if ($address->line2){{ $address->line2 }}<br>@endif
                        {{ $address->city }}, {{ $address->region }}<br>{{ $address->phone }}
                    </address>
                    <div class="mt-4 flex gap-3">
                        <x-button variant="secondary" size="sm" :href="route('account.addresses.edit', $address)">{{ __('Edit') }}</x-button>
                        <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" x-data @submit="if (! confirm(@js(__('Remove this address?')))) $event.preventDefault()">
                            @csrf @method('DELETE')<x-button type="submit" variant="ghost" size="sm">{{ __('Remove') }}</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-account.layout>
