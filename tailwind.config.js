import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';
import colors from 'tailwindcss/colors';

/** Storefront Tailwind config (the admin panel has its own in resources/css/filament/admin). */
export default {
    content: [
        './resources/views/layouts/**/*.blade.php',
        './resources/views/components/**/*.blade.php',
        './resources/views/shop/**/*.blade.php',
        './resources/views/auth/**/*.blade.php',
        './resources/views/account/**/*.blade.php',
        './resources/views/livewire/**/*.blade.php',
        './resources/views/errors/**/*.blade.php',
        './resources/js/**/*.js',
        './app/View/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                rose: colors.rose,
                // Deep plum: the brand's "velvet box" colour.
                plum: {
                    50: '#fbf3f8',
                    100: '#f5e4ef',
                    200: '#ebc8de',
                    300: '#d99dc2',
                    400: '#c06c9e',
                    500: '#a2477f',
                    600: '#853366',
                    700: '#5c1a3e',
                    800: '#3f1230',
                    900: '#2a0d22',
                    950: '#1a0815',
                },
                gold: {
                    100: '#fdf3dc',
                    200: '#fde6b0',
                    300: '#f3cd7f',
                    400: '#e0b25c',
                    500: '#c8963e',
                    600: '#a77a2c',
                    700: '#7e5a1f',
                },
                cream: {
                    50: '#fffbf8',
                    100: '#fbf6f4',
                    200: '#f6ebe6',
                    300: '#eedcd4',
                },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                display: ['Fraunces', 'Georgia', 'serif'],
                script: ['Caveat', 'cursive'],
            },
            borderRadius: {
                '4xl': '2rem',
            },
            boxShadow: {
                card: '0 0 0 1px rgba(120,40,70,.06), 0 1px 2px rgba(60,20,40,.04), 0 12px 32px -16px rgba(120,30,70,.18)',
                lift: '0 0 0 1px rgba(225,29,72,.12), 0 2px 4px rgba(60,20,40,.05), 0 26px 50px -20px rgba(160,30,80,.32)',
                glow: '0 18px 40px -14px rgba(225,29,72,.55)',
            },
            keyframes: {
                rise: { from: { opacity: 0, transform: 'translateY(14px)' }, to: { opacity: 1, transform: 'none' } },
                float: { '0%,100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-8px)' } },
                marquee: { from: { transform: 'translateX(0)' }, to: { transform: 'translateX(-50%)' } },
                pop: { '0%': { transform: 'scale(1)' }, '40%': { transform: 'scale(1.35)' }, '100%': { transform: 'scale(1)' } },
                shimmer: { from: { backgroundPosition: '-200% 0' }, to: { backgroundPosition: '200% 0' } },
            },
            animation: {
                rise: 'rise .6s cubic-bezier(.22,1,.36,1) both',
                float: 'float 6s ease-in-out infinite',
                marquee: 'marquee 38s linear infinite',
                pop: 'pop .45s ease-out',
                shimmer: 'shimmer 2.2s linear infinite',
            },
        },
    },
    plugins: [forms, typography],
};
