import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './app/Support/Tampilan.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                laut: {
                    DEFAULT: '#0B4F6C',
                    tekan: '#083A50',
                    gelap: '#062C3E',
                    muda: '#E6F1F6',
                    aksen: '#2E8BC0',
                    terang: '#8FD3F4',
                    sorot: '#F3F8FB',
                },
                tinta: {
                    DEFAULT: '#102A43',
                    redup: '#486581',
                    garis: '#7B8794',
                    halus: '#D9E2EC',
                    latar: '#F5F7FA',
                },
            },
        },
    },
    plugins: [],
};
