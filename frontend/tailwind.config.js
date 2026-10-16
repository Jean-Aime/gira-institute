/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './index.html',
    './src/**/*.{js,ts,jsx,tsx}',
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50:  '#eff6ff',
          100: '#dbeafe',
          500: '#3b82f6',
          600: '#2563eb',
          700: '#1d4ed8',
          800: '#1e40af',
          900: '#1e3a8a',
        },
        /* GIRA editorial palette — additive semantic tokens (existing classes unaffected) */
        ink:    { DEFAULT: '#0e1525', 800: '#16203a', 700: '#1f2b47', 600: '#2a3859' },
        ivory:  { DEFAULT: '#f7f5ef', deep: '#efece3' },
        stone:  { 50: '#faf9f6', 100: '#f2f0ea', 200: '#e5e1d6', 300: '#d2ccbc', 400: '#a8a08c', 500: '#7d7663', 600: '#5b5647', 700: '#423e34', 800: '#2b2923', 900: '#1a1916' },
        gold:   { 300: '#d9c79a', 400: '#c9b072', 500: '#b39a55', 600: '#937f42' },
      },
      fontFamily: {
        sans:    ['Inter', 'ui-sans-serif', 'system-ui', 'Segoe UI', 'sans-serif'],
        display: ['Fraunces', 'Georgia', 'Cambria', 'serif'],
      },
      transitionTimingFunction: {
        'out-expo': 'cubic-bezier(0.19, 1, 0.22, 1)',
      },
      animation: {
        'fade-in': 'fade-in 0.5s cubic-bezier(0.19, 1, 0.22, 1) both',
      },
      keyframes: {
        'fade-in': {
          from: { opacity: '0', transform: 'translateY(6px)' },
          to:   { opacity: '1', transform: 'translateY(0)' },
        },
      },
    },
  },
  plugins: [],
}
