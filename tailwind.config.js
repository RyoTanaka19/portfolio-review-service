import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            // お知らせ（FlashMessage）が、右から滑り込み、右へ滑って消える動き
            keyframes: {
                'flash-in': { from: { transform: 'translateX(calc(100% + 1rem))' } },
                'flash-out': { to: { transform: 'translateX(calc(100% + 1rem))' } },
            },
            animation: {
                'flash-in': 'flash-in 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.25s backwards',
                'flash-out': 'flash-out 0.8s cubic-bezier(0.64, 0, 0.78, 0) forwards',
            },
        },
    },

    plugins: [forms],
};
