const defaultTheme = require('tailwindcss/defaultTheme');
const forms = require('@tailwindcss/forms');

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Reach4Christ Official Brand Colors
                brand: {
                    'primary': '#006400',    // Dark Green
                    'secondary': '#90EE90',  // Light Green
                    'accent': '#D4AF37',     // Gold
                    'dark-green': '#1a4d2e', // Overlay
                    'dark-text': '#2C3E50',
                    'medium-gray': '#6B7280',
                    'off-white': '#F5F5F5',
                },
                // Mapping Primary to Brand Green for backward compatibility/global update
                primary: {
                    50: '#f0fdf4',
                    100: '#dcfce7',
                    200: '#bbf7d0',
                    300: '#90EE90', // Brand Secondary
                    400: '#4ade80',
                    500: '#22c55e',
                    600: '#006400', // Brand Primary (Main buttons often use 600)
                    700: '#15803d',
                    800: '#166534',
                    900: '#14532d',
                    950: '#1a4d2e', // Brand Dark Green Overlay
                },
                // Gold/Yellow for accents
                gold: {
                    DEFAULT: '#D4AF37',
                    50: '#fefce8',
                    100: '#fef9c3',
                    200: '#fef08a',
                    300: '#fde047',
                    400: '#facc15',
                    500: '#D4AF37', // Brand Accent
                    600: '#ca8a04',
                    700: '#a16207',
                },
                // Supporting colors
                'off-white': '#F5F5F5',
                'dark-gray': '#2C3E50',
                'medium-gray': '#6B7280',
            },
        },
    },

    plugins: [forms],
};
