import forms from '@tailwindcss/forms';

const v = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                primary: v('primary'),
                secondary: v('secondary'),
                sidebar: v('sidebar'),
                sidebartext: v('sidebar-text'),
                page: v('page'),
            },
            fontFamily: {
                sans: ['var(--font-body)', 'Hind Siliguri', 'system-ui', 'sans-serif'],
            },
        },
    },
    plugins: [forms],
};
