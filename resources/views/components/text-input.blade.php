@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-chili-600 focus:ring-chili-600 rounded-md shadow-sm']) }}>
