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
                terra: {
                    50: '#fff4ee', 100: '#ffe5d5', 200: '#fecaaa', 300: '#fda574',
                    400: '#fb773c', 500: '#f35a1a', 600: '#e4430f', 700: '#bd3110',
                    800: '#962916', 900: '#792515',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
