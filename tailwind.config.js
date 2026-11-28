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
                // Peran (dipetakan dari resources/css/tokens.css)
                primary: 'var(--color-primary)',
                'primary-hover': 'var(--color-primary-hover)',
                accent: 'var(--color-accent)',
                surface: 'var(--color-surface)',
                'surface-muted': 'var(--color-surface-muted)',
                ink: 'var(--color-text)',
                muted: 'var(--color-text-muted)',
                line: 'var(--color-border)',
                'line-strong': 'var(--color-border-strong)',
                focus: 'var(--color-focus)',

                navy: {
                    50: 'var(--navy-50)',
                    100: 'var(--navy-100)',
                    200: 'var(--navy-200)',
                    500: 'var(--navy-500)',
                    600: 'var(--navy-600)',
                    700: 'var(--navy-700)',
                    800: 'var(--navy-800)',
                    900: 'var(--navy-900)',
                },
                maroon: {
                    50: 'var(--maroon-50)',
                    100: 'var(--maroon-100)',
                    600: 'var(--maroon-600)',
                    700: 'var(--maroon-700)',
                },
                success: { 50: 'var(--success-50)', 700: 'var(--success-700)' },
                warning: { 50: 'var(--warning-50)', 700: 'var(--warning-700)' },
                danger: { 50: 'var(--danger-50)', 700: 'var(--danger-700)' },
                info: { 50: 'var(--info-50)', 700: 'var(--info-700)' },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                sm: 'var(--radius-sm)',
                md: 'var(--radius-md)',
                lg: 'var(--radius-lg)',
                xl: 'var(--radius-xl)',
            },
            boxShadow: {
                sm: 'var(--shadow-sm)',
                md: 'var(--shadow-md)',
                lg: 'var(--shadow-lg)',
            },
        },
    },

    plugins: [forms],
};
