import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Theme-aware tokens, defined in resources/css/app.css
                canvas: token('canvas'),
                surface: token('surface'),
                subtle: token('subtle'),
                line: token('line'),
                ink: token('ink'),
                muted: token('muted'),
                // Theme bleu nuit et or : 700 is the primary button, gold the accent.
                brand: {
                    50: '#eef3fb',
                    100: '#d9e3f4',
                    200: '#b6c8e9',
                    300: '#8aa6d9',
                    400: '#5d7fc2',
                    500: '#3d60a8',
                    600: '#2d4b8c',
                    700: '#213a72',
                    800: '#192d5a',
                    900: '#132246',
                    950: '#0c162f',
                },
                gold: {
                    300: '#e8c96b',
                    400: '#d4a72c',
                    500: '#b8891b',
                },
            },
            borderRadius: {
                '2xl': '0.875rem',
                '3xl': '1rem',
            },
            boxShadow: {
                card: '0 1px 2px rgb(15 23 42 / 0.05), 0 1px 3px rgb(15 23 42 / 0.08)',
            },
            keyframes: {
                // Petite oscillation de la cloche quand des rappels sont a traiter.
                bell: {
                    '0%, 100%': { transform: 'rotate(0)' },
                    '15%, 45%': { transform: 'rotate(14deg)' },
                    '30%, 60%': { transform: 'rotate(-12deg)' },
                    '75%': { transform: 'rotate(5deg)' },
                },
            },
            animation: {
                bell: 'bell 0.9s ease-in-out 1',
            },
        },
    },

    plugins: [forms],
};
