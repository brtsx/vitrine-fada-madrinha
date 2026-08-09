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
                brand: {
                    ink: '#500010',
                    red: '#B00018',
                    rose: '#E898B8',
                    gold: '#F8C858',
                    soft: '#F7F2F3',
                    mist: '#FFFCFB',
                    line: '#E8E0E2',
                    mute: '#6B5A5E',
                    inksoft: '#F3E6E9',
                },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', ...defaultTheme.fontFamily.serif],
                montserrat: ['Montserrat', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1.125rem',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(28, 18, 20, 0.05), 0 4px 12px rgba(28, 18, 20, 0.04)',
                lift: '0 2px 8px rgba(80, 0, 16, 0.08)',
            },
            transitionDuration: {
                180: '180ms',
            },
            keyframes: {
                'soft-rise': {
                    '0%': { opacity: '0', transform: 'translateY(4px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
            },
            animation: {
                'soft-rise': 'soft-rise 200ms ease-out',
                'fade-in': 'fade-in 180ms ease-out',
            },
        },
    },

    plugins: [forms],
};
