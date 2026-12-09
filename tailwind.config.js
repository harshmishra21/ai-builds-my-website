import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', '[data-scheme="dark"]'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                display: ['Inter', ...defaultTheme.fontFamily.sans],
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                serif: ['"Bodoni Moda"', '"Playfair Display"', 'Georgia', 'serif'],
            },
            colors: {
                ovsPaper: '#f4f6f0',
                ovsInk: '#10150d',
                ovsInk2: '#4b5546',
                ovsAccent: '#3d6a12',
                ovsSoft: '#c4dc52',
                ovsForest: '#0e1a10',
                ovsMist: '#e6eff5',
            },
        },
    },
    plugins: [forms],
};
