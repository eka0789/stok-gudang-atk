/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
            },
            spacing: {
                68: '17rem',
            },
            boxShadow: {
                '2xs': '0 1px 2px rgba(15, 23, 42, 0.04)',
                xs: '0 1px 3px rgba(15, 23, 42, 0.07)',
            },
        },
    },
    plugins: [],
};
