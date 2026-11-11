import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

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
            },
            backgroundImage: {
                'brand-gradient': `linear-gradient(135deg, ${colors.emerald[500]}, ${colors.emerald[700]})`,
                'brand-gradient-hover': `linear-gradient(135deg, ${colors.emerald[600]}, ${colors.emerald[800]})`,
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
