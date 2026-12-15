import preset from '../../../../vendor/filament/filament/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/**/*.php',
        './resources/views/filament/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                display: ['Fraunces', 'Georgia', 'serif'],
            },
            colors: {
                plum: {
                    50: '#fdf2f8',
                    100: '#f9e1ee',
                    200: '#f1c2db',
                    300: '#e394bd',
                    400: '#c9608f',
                    500: '#a63d6e',
                    600: '#7d2652',
                    700: '#5c1a3e',
                    800: '#3f1230',
                    900: '#2a0d22',
                    950: '#1a0815',
                },
                gold: {
                    50: '#fdf8ec',
                    100: '#f9edcc',
                    200: '#f3d995',
                    300: '#e9bf5f',
                    400: '#dca743',
                    500: '#c8963e',
                    600: '#a8742c',
                    700: '#855627',
                    800: '#6d4525',
                    900: '#5c3a23',
                },
            },
        },
    },
}
