@props(['status'])

@php
    $tone = match ($status) {
        \App\Enums\OrderStatus::Delivered, \App\Enums\OrderStatus::Completed => 'leaf',
        \App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded => 'red',
        \App\Enums\OrderStatus::Pending => 'ink',
        default => 'honey',
    };
@endphp

<x-badge :tone="$tone">{{ $status->getLabel() }}</x-badge>
