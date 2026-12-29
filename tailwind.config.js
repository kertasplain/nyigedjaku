import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#eef6f5',
                    100: '#d5eae7',
                    200: '#add5d0',
                    300: '#7cb9b2',
                    400: '#4e9991',
                    500: '#317d76',
                    600: '#24635f',
                    700: '#1f504d',
                    800: '#1d413f',
                    900: '#1b3736',
                    950: '#0b1e1e',
                },
                gold: {
                    400: '#e5b84b',
                    500: '#d49d29',
                    600: '#b67d1e',
                },
            },
        },
    },

    plugins: [forms, typography],
};
