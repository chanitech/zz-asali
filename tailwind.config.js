import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                honey: {
                    50: '#FFF9E8',
                    100: '#FEF0C7',
                    200: '#FDE08A',
                    300: '#FBCB4B',
                    400: '#F3B420',
                    500: '#E8A317',
                    600: '#C7810D',
                    700: '#9A5F0E',
                    800: '#7A4A12',
                },
                bark: {
                    50: '#FBF6EF',
                    100: '#F3E8D8',
                    200: '#E4D0B3',
                    300: '#CFAE82',
                    400: '#B48653',
                    500: '#8F6636',
                    600: '#74502A',
                    700: '#66431B',
                    800: '#5A3A12',
                    900: '#3D2609',
                    950: '#261604',
                },
                cream: {
                    DEFAULT: '#FFF8E7',
                    100: '#FBEFD0',
                },
                leaf: {
                    50: '#F2F8EC',
                    100: '#E0EFD3',
                    200: '#C2DEA9',
                    300: '#9CC875',
                    400: '#78AE4C',
                    500: '#5E9339',
                    600: '#4A7A2C',
                    700: '#3B6326',
                    800: '#2F4E21',
                    900: '#263F1C',
                },
            },
            fontFamily: {
                sans: defaultTheme.fontFamily.sans,
                // System serif stack: warm headings without a webfont download.
                display: ['"Iowan Old Style"', '"Palatino Linotype"', 'Palatino', 'Georgia', 'ui-serif', 'serif'],
            },
            boxShadow: {
                card: '0 1px 2px rgba(90, 58, 18, 0.06), 0 8px 24px -8px rgba(90, 58, 18, 0.14)',
                lift: '0 2px 4px rgba(90, 58, 18, 0.08), 0 16px 32px -12px rgba(90, 58, 18, 0.24)',
            },
        },
    },

    plugins: [forms],
};
