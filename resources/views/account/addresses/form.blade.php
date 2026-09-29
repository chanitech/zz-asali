@php($editing = $address->exists)

<x-account.layout :title="$editing ? __('Edit address') : __('New address')">
    <form method="POST" action="{{ $editing ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="max-w-2xl rounded-3xl bg-white p-6 shadow-card sm:p-8" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ([
                ['label', __('Label (Home, Work…)'), 'text', false, 'sm:col-span-2'],
                ['recipient_name', __('Full name'), 'text', true, ''],
                ['phone', __('Phone'), 'tel', true, ''],
                ['line1', __('Street address'), 'text', true, 'sm:col-span-2'],
                ['line2', __('Apartment, landmark or extra details'), 'text', false, 'sm:col-span-2'],
                ['city', __('City or town'), 'text', true, ''],
                ['postal_code', __('Postal code'), 'text', false, ''],
            ] as [$field, $label, $type, $required, $class])
                <div class="{{ $class }}">
                    <label for="{{ $field }}" class="block text-sm font-semibold text-ink-800">{{ $label }}@unless ($required) <span class="font-normal text-ink-600">{{ __('(optional)') }}</span>@endunless</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $address->{$field}) }}" @if ($required) aria-required="true" @endif
                           @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                           class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700 aria-[invalid=true]:border-chili-700">
                    @error($field)<p id="{{ $field }}-error" class="mt-1.5 text-sm text-chili-800" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="region" class="block text-sm font-semibold text-ink-800">{{ __('Region') }}</label>
                <select id="region" name="region" aria-required="true" @error('region') aria-invalid="true" aria-describedby="region-error" @enderror class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700">
                    <option value="">{{ __('Choose your region') }}</option>
                    @foreach (config('shop.regions') as $region)
                        <option value="{{ $region }}" @selected(old('region', $address->region) === $region)>{{ $region }}</option>
                    @endforeach
                </select>
                @error('region')<p id="region-error" class="mt-1.5 text-sm text-chili-800" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>

        <label class="mt-5 flex min-h-10 cursor-pointer items-center gap-3">
            <input type="hidden" name="is_default" value="0">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default)) class="h-5 w-5 rounded border-ink-400 text-honey-600 focus:ring-honey-700">
            {{ __('Use as my default address') }}
        </label>

        <div class="mt-6 flex gap-3">
            <x-button type="submit">{{ __('Save address') }}</x-button>
            <x-button variant="secondary" :href="route('account.addresses.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-account.layout>
