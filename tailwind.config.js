import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
         "./node_modules/flowbite/**/*.js",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                // Storefront type: Syne for display, Bodoni Moda italic for accents (see resources/css/couture.css)
                display: ['Syne', 'Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['"Bodoni Moda"', ...defaultTheme.fontFamily.serif],
            },
            // Bold Couture is monochrome: black accents on white, as on boldcouture.co.ls
            colors: {
                // Storefront palette, mirrors the CSS variables in couture.css
                ink: '#111111',
                paper: '#f5f5f5',
                panel: '#e8e8e8',
                smoke: '#8c8c8c',
                brand: {
                    50: '#f9fafb',
                    100: '#f3f4f6',
                    200: '#e5e7eb',
                    300: '#d1d5db',
                    400: '#9ca3af',
                    500: '#374151',
                    600: '#111827',
                    700: '#000000',
                    800: '#000000',
                    900: '#000000',
                },
            },
        },
    },

    plugins: [
        forms,
        typography,
        require('flowbite/plugin'),
        ],
};
