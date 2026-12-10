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
                // Titres : plus de caractere, chargee avec Inter dans resources/views/app.blade.php.
                display: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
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
                    100: '#faf1d6',
                    200: '#f3e0a3',
                    300: '#e8c96b',
                    400: '#d4a72c',
                    500: '#b8891b',
                    600: '#946b12',
                },
            },
            borderRadius: {
                '2xl': '1rem',
                '3xl': '1.25rem',
            },
            boxShadow: {
                card: '0 1px 2px rgb(15 23 42 / 0.04), 0 4px 16px -6px rgb(19 34 70 / 0.10)',
                lift: '0 2px 4px rgb(15 23 42 / 0.05), 0 18px 40px -16px rgb(19 34 70 / 0.28)',
                glow: '0 0 0 1px rgb(212 167 44 / 0.35), 0 10px 30px -10px rgb(212 167 44 / 0.45)',
                brand: '0 1px 0 rgb(255 255 255 / 0.18) inset, 0 8px 20px -8px rgb(33 58 114 / 0.65)',
            },
            keyframes: {
                // Apparition des pages et des cartes.
                'fade-up': { from: { opacity: '0', transform: 'translateY(10px)' }, to: { opacity: '1', transform: 'translateY(0)' } },
                'fade-in': { from: { opacity: '0' }, to: { opacity: '1' } },
                'scale-in': { from: { opacity: '0', transform: 'scale(.96)' }, to: { opacity: '1', transform: 'scale(1)' } },
                'slide-down': { from: { opacity: '0', transform: 'translateY(-8px)' }, to: { opacity: '1', transform: 'translateY(0)' } },
                // Barres des graphiques qui montent depuis zero.
                'grow-y': { from: { transform: 'scaleY(0)' }, to: { transform: 'scaleY(1)' } },
                float: { '0%, 100%': { transform: 'translate3d(0, 0, 0)' }, '50%': { transform: 'translate3d(0, -14px, 0)' } },
                drift: { '0%, 100%': { transform: 'translate3d(0, 0, 0) scale(1)' }, '50%': { transform: 'translate3d(30px, -20px, 0) scale(1.08)' } },
                shimmer: { from: { backgroundPosition: '-200% 0' }, to: { backgroundPosition: '200% 0' } },
                'pulse-ring': { '0%': { boxShadow: '0 0 0 0 rgb(239 68 68 / .55)' }, '70%': { boxShadow: '0 0 0 7px rgb(239 68 68 / 0)' }, '100%': { boxShadow: '0 0 0 0 rgb(239 68 68 / 0)' } },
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
                'fade-up': 'fade-up .55s cubic-bezier(.22, 1, .36, 1) both',
                'fade-in': 'fade-in .4s ease-out both',
                'scale-in': 'scale-in .35s cubic-bezier(.22, 1, .36, 1) both',
                'slide-down': 'slide-down .45s cubic-bezier(.22, 1, .36, 1) both',
                'grow-y': 'grow-y .9s cubic-bezier(.22, 1, .36, 1) both',
                float: 'float 7s ease-in-out infinite',
                drift: 'drift 14s ease-in-out infinite',
                shimmer: 'shimmer 2.2s linear infinite',
                'pulse-ring': 'pulse-ring 2s ease-out infinite',
            },
        },
    },

    plugins: [forms],
};
