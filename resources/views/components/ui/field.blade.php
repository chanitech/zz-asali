@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'required' => false, 'live' => false, 'inputmode' => null])

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-semibold text-ink-800">
        {{ $label }}@unless ($required) <span class="font-normal text-ink-600">{{ __('(optional)') }}</span>@endunless
    </label>
    <input id="{{ $name }}" type="{{ $type }}" wire:model{{ $live ? '.live' : '' }}="{{ $name }}"
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @if ($inputmode) inputmode="{{ $inputmode }}" @endif
           @if ($required) aria-required="true" @endif
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           class="mt-1.5 block w-full rounded-xl border-ink-400 bg-white focus:border-honey-700 focus:ring-honey-700 aria-[invalid=true]:border-chili-700">
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-chili-800" role="alert">{{ $message }}</p>
    @enderror
</div>
