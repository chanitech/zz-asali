<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center justify-center rounded-full bg-honey-500 px-6 py-2 text-sm font-semibold text-bark-900 shadow-sm transition-colors hover:bg-honey-400 focus:outline-none focus:ring-2 focus:ring-honey-700 focus:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
