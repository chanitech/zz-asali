@props(['text'])

{{-- html_input=strip and allow_unsafe_links=false make the output safe to print unescaped. --}}
<div {{ $attributes->class('prose-honey') }}>
    {!! \Illuminate\Support\Str::markdown((string) $text, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
</div>
