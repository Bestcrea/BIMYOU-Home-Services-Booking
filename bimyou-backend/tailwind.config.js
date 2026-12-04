import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/livewire/src/Features/SupportPagination/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/Livewire/**/*.php',
    ],
    safelist: [
        'bg-imperial-blue',
        'text-imperial-blue',
        'bg-white-convolvulus',
        'text-white-convolvulus',
        'bg-bimyon-gold',
        'bg-bimyon-gold-dark',
        'bg-bimyon-gold-soft',
        'text-bimyon-gold',
        'text-bimyon-gold-text',
        'text-bimyon-ink',
        'text-bimyon-muted',
        'bg-bimyon-soft',
        'bg-bimyon-dark',
        'bg-bimyon-deep',
        'bg-bimyon-convolvulus',
        'border-bimyon-line',
        'border-bimyon-gold',
        'shadow-card',
        'shadow-bar',
        'font-arabic',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', 'Tajawal', ...defaultTheme.fontFamily.sans],
                arabic: ['Tajawal', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                'imperial-blue': '#021F94',
                'white-convolvulus': '#F5F2F3',
                bimyon: {
                    primary: '#021F94',
                    dark: '#0A1A6B',
                    deep: '#050F3D',
                    gold: '#C5A059',
                    'gold-dark': '#B08B43',
                    'gold-soft': '#F6EEDB',
                    'gold-text': '#7A5C1E',
                    ink: '#0B1F3A',
                    muted: '#6B7280',
                    soft: '#F2F5FC',
                    line: '#E3E8F4',
                    convolvulus: '#F5F2F3',
                },
            },
            boxShadow: {
                card: '0 8px 24px rgba(2, 31, 148, 0.08)',
                bar: '0 12px 32px rgba(2, 31, 148, 0.35)',
            },
        },
    },
    plugins: [],
};
