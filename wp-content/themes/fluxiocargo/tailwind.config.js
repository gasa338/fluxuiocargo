/**
 * Tailwind konfiguracija teme Fluxiocargo.
 *
 * Boje primary/secondary/accent dolaze iz Opcija teme (Berza > Podešavanja > Boje)
 * kao CSS promenljive (--fc-primary: "242 135 5") - vidi inc/core/assets.php.
 * Zato rade i modifikatori providnosti: bg-primary/10, text-secondary/70 ...
 *
 * Build:  npm run build   (ili npm run watch tokom razvoja)
 */
/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './inc/**/*.php',
    './page-templates/**/*.php',
    './template-parts/**/*.php',
    './woocommerce/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    container: { center: true, padding: '1rem', screens: { '2xl': '1320px' } },
    extend: {
      colors: {
        primary: 'rgb(var(--fc-primary, 242 135 5) / <alpha-value>)',
        secondary: 'rgb(var(--fc-secondary, 30 42 90) / <alpha-value>)',
        accent: 'rgb(var(--fc-accent, 15 157 88) / <alpha-value>)',
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
