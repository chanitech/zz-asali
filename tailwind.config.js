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
            // Sampled from the Z&Z Asali poster: red "ASALI" wordmark, forest-green
            // ribbons, golden honey, cream panels and the dark wood contact strip.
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
                    900: '#5C3810',
                },
                chili: {
                    50: '#FFF1F1',
                    100: '#FFE0E0',
                    200: '#FFC6C6',
                    300: '#FF9C9D',
                    400: '#F8605F',
                    500: '#E8312F',
                    600: '#C8161C',
                    700: '#A81118',
                    800: '#8B1318',
                    900: '#731619',
                    950: '#3F0607',
                },
                ink: {
                    50: '#FAF7F2',
                    100: '#F2EDE5',
                    200: '#E5DDD1',
                    300: '#CFC3B3',
                    400: '#9D8F7E',
                    500: '#7C6F60',
                    600: '#62564A',
                    700: '#4A3F35',
                    800: '#342A20',
                    900: '#251C14',
                    950: '#17110B',
                },
                mist: '#FFF7E6',
                leaf: {
                    50: '#EFF7EF',
                    100: '#D9EDDA',
                    200: '#B5DAB8',
                    300: '#84BF8A',
                    400: '#52A05B',
                    500: '#33823D',
                    600: '#24692F',
                    700: '#1F5A2A',
                    800: '#1B4824',
                    900: '#163C1F',
                    950: '#09210E',
                },
            },
            fontFamily: {
                sans: defaultTheme.fontFamily.sans,
                display: defaultTheme.fontFamily.sans,
            },
            boxShadow: {
                card: '0 0 0 1px rgba(37, 28, 20, 0.05), 0 1px 2px rgba(37, 28, 20, 0.06), 0 8px 24px -8px rgba(37, 28, 20, 0.14)',
                lift: '0 2px 4px rgba(37, 28, 20, 0.08), 0 16px 32px -12px rgba(37, 28, 20, 0.24)',
                glow: '0 12px 28px -10px rgba(200, 22, 28, 0.55)',
            },
        },
    },

    plugins: [forms],
};
