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
                    50: '#FFFBEB',
                    100: '#FEF3C7',
                    200: '#FDE68A',
                    300: '#FBCB4B',
                    400: '#F3B420',
                    500: '#E8A317',
                    600: '#C7810D',
                    700: '#9A5F0E',
                    800: '#7A4A12',
                },
                ink: {
                    50: '#F7F7F5',
                    100: '#EFEFEC',
                    200: '#E1E1DC',
                    300: '#C9C9C2',
                    400: '#8A8A82',
                    500: '#6B6B64',
                    600: '#5A5A54',
                    700: '#44443F',
                    800: '#2E2E2B',
                    900: '#1F1F1F',
                    950: '#121212',
                },
                mist: '#F7F7F5',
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
                display: defaultTheme.fontFamily.sans,
            },
            boxShadow: {
                card: '0 0 0 1px rgba(31, 31, 31, 0.05), 0 1px 2px rgba(31, 31, 31, 0.06), 0 8px 24px -8px rgba(31, 31, 31, 0.14)',
                lift: '0 2px 4px rgba(31, 31, 31, 0.08), 0 16px 32px -12px rgba(31, 31, 31, 0.24)',
            },
        },
    },

    plugins: [forms],
};
