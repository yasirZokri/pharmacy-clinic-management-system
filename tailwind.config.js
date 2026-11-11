import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

const surface = {
    white: '#fdfdfb',
    mint: '#f5faf7',
    sand: '#fdfaf1',
};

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
                primary: colors.emerald,
                gray: colors.stone,
                surface,
            },
            backgroundImage: {
                'brand-gradient': `linear-gradient(135deg, ${colors.emerald[500]}, ${colors.emerald[700]})`,
                'brand-gradient-hover': `linear-gradient(135deg, ${colors.emerald[600]}, ${colors.emerald[800]})`,
                'app-surface': `linear-gradient(135deg, ${surface.white} 0%, ${surface.mint} 55%, ${surface.sand} 100%)`,
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
