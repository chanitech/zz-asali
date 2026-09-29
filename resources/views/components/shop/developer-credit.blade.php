@php($dev = config('app.developer'))

<p {{ $attributes->class('flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-center') }}>
    <span>{!! __('Designed & developed by :company', ['company' => '<a href="'.e($dev['url']).'" target="_blank" rel="noopener" class="font-semibold hover:text-honey-300">'.e($dev['name']).'</a>']) !!}</span>
    <span class="opacity-50" aria-hidden="true">&middot;</span>
    <a href="tel:{{ preg_replace('/\s+/', '', $dev['phone']) }}" class="hover:text-honey-300">{{ $dev['phone'] }}</a>
    <span class="opacity-50" aria-hidden="true">&middot;</span>
    <a href="mailto:{{ $dev['email'] }}" class="hover:text-honey-300">{{ $dev['email'] }}</a>
</p>
