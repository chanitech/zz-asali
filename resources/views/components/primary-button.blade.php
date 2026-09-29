<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center justify-center rounded-full bg-chili-600 px-6 py-2 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-chili-700 hover:shadow-glow focus:outline-none focus:ring-2 focus:ring-chili-700 focus:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
