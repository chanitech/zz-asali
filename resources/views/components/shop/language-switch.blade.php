{{-- Kiswahili / English toggle. Links (not a form) so it works without JavaScript and can be shared. --}}
<div {{ $attributes->class('inline-flex items-center gap-0.5 rounded-full bg-white p-0.5 ring-1 ring-inset ring-ink-200') }} role="group" aria-label="{{ __('Language') }}">
    @foreach (config('app.locales') as $code => $meta)
        @php($active = app()->getLocale() === $code)
        <a
            href="{{ route('locale.switch', $code) }}"
            hreflang="{{ $code }}"
            lang="{{ $code }}"
            title="{{ $meta['name'] }}"
            @if ($active) aria-current="true" @endif
            @class([
                'inline-flex min-h-8 items-center rounded-full px-2 text-xs sm:px-2.5 font-bold tracking-wide transition-colors',
                'bg-chili-600 text-white shadow-sm' => $active,
                'text-ink-600 hover:bg-ink-100 hover:text-ink-900' => ! $active,
            ])
        >{{ $meta['short'] }}</a>
    @endforeach
</div>
