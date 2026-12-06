import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * SIPROGRES Design System
 * ------------------------------------------------------------------
 * Blue technology + elegant orange accent.
 * Central place to tune the theme. Overriding `indigo` keeps legacy
 * screens on-brand without touching every utility class.
 *
 * @type {import('tailwindcss').Config}
 */
const brand = {
    50: '#EAF4FC',
    100: '#D6EAF8',
    200: '#ADD4F0',
    300: '#83BEE8',
    400: '#4FA3DE',
    500: '#2589D8',
    600: '#1261A0',
    700: '#0E5088',
    800: '#0B3F6E',
    900: '#0B2340',
    950: '#071829',
};

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                brand,
                indigo: brand,
                navy: {
                    DEFAULT: '#0B2340',
                    800: '#0E2E52',
                    900: '#081A30',
                    950: '#050F1E',
                },
                accent: {
                    50: '#FFF7ED',
                    100: '#FFF1DF',
                    200: '#FDE0C0',
                    300: '#FBC98F',
                    400: '#F6A64E',
                    500: '#F28C28',
                    600: '#E0761A',
                    700: '#B85F10',
                    800: '#924A10',
                    900: '#783D12',
                },
                canvas: '#F5F8FC',
                surface: '#FFFFFF',
                ink: '#172B4D',
                muted: '#64748B',
                line: '#E2E8F0',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16, 24, 40, 0.04), 0 6px 20px -8px rgba(16, 24, 40, 0.10)',
                card: '0 1px 3px rgba(11, 35, 64, 0.05), 0 12px 32px -16px rgba(11, 35, 64, 0.18)',
                lift: '0 20px 45px -20px rgba(11, 35, 64, 0.35)',
                sidebar: '12px 0 40px -20px rgba(8, 26, 48, 0.55)',
            },
            borderRadius: {
                xl2: '0.875rem',
            },
            keyframes: {
                'fade-in-up': {
                    '0%': { opacity: '0', transform: 'translateY(6px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
            },
            animation: {
                'fade-in-up': 'fade-in-up 0.3s ease-out both',
            },
        },
    },

    plugins: [forms],
};
