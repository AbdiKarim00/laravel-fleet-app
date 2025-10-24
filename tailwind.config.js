import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    './storage/framework/views/*.php',
    './resources/views/**/*.blade.php',
    './resources/js/**/*.tsx',
    './resources/js/**/*.ts',
  ],
  darkMode: ['class'],
  theme: {
    container: {
      center: true,
      padding: '2rem',
      screens: {
        '2xl': '1400px',
      },
    },
    extend: {
      colors: {
        border: 'hsl(214.3,31.8%,91.4%)',
        input: 'hsl(214.3,31.8%,91.4%)',
        ring: 'hsl(44,58%,48%)', // Ring/Focus same as primary
        background: 'hsl(164,40%,95%)', // Primary background color
        foreground: 'hsl(222.2,84%,4.9%)', // Foreground color
        primary: {
          DEFAULT: 'hsl(44,58%,48%)', // Primary color: Gold
          foreground: 'hsl(222.2,84%,4.9%)', // Foreground for primary: Dark
        },
        secondary: {
          DEFAULT: 'hsl(164,67%,13%)', // Secondary color: Dark Emerald
          foreground: 'hsl(164,40%,95%)', // Foreground for secondary: Light Emerald
        },
        destructive: {
          DEFAULT: 'hsl(0 84.2% 60.2%)',
          foreground: 'hsl(0 0% 98%)',
        },
        muted: {
          DEFAULT: 'hsl(164,40%,95%)', // Muted same as background
          foreground: 'hsl(215.4,16.3%,46.9%)',
        },
        accent: {
          DEFAULT: 'hsl(210 40% 96.1%)',
          foreground: 'hsl(222.2,47.4%,11.2%)',
        },
        popover: {
          DEFAULT: 'hsl(0 0% 100%)',
          foreground: 'hsl(222.2,47.4%,11.2%)',
        },
        card: {
          DEFAULT: 'hsl(0 0% 100%)', // Card background: White
          foreground: 'hsl(222.2,47.4%,11.2%)',
        },
        // Custom branding colors
        brand: {
          'light-emerald': '#E6F4EF',
          'dark-emerald': '#0B5D4C',
          'gold': '#C5A830',
        },
        // Fleet Management specific colors - updated to align with new scheme
        fleet: {
          primary: 'hsl(44,58%,48%)', // Gold
          secondary: 'hsl(164,67%,13%)', // Dark Emerald
          accent: '#dc2626', // Keep red for danger/alert
          warning: '#d97706', // Keep amber for warning
          success: '#16a34a', // Keep green for success
          info: '#0284c7', // Keep sky for info
        },
        status: {
          available: 'hsl(164,67%,13%)', // Dark Emerald
          assigned: 'hsl(44,58%,48%)', // Gold
          maintenance: '#d97706', // Amber for maintenance
          retired: 'hsl(215.4,16.3%,46.9%)', // Muted grey
          damaged: '#dc2626', // Red for damaged
        },
      },
      borderRadius: {
        lg: 'var(--radius)',
        md: 'calc(var(--radius) - 2px)',
        sm: 'calc(var(--radius) - 4px)',
      },
      fontFamily: {
        sans: ['Inter', ...defaultTheme.fontFamily.sans],
        mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
      },
      fontSize: {
        '2xs': ['0.625rem', { lineHeight: '0.75rem' }],
      },
      spacing: {
        '18': '4.5rem',
        '88': '22rem',
        '128': '32rem',
      },
      animation: {
        'accordion-down': 'accordion-down 0.2s ease-out',
        'accordion-up': 'accordion-up 0.2s ease-out',
        'fade-in': 'fade-in 0.5s ease-in-out',
        'slide-in': 'slide-in 0.3s ease-out',
        'bounce-subtle': 'bounce-subtle 2s infinite',
      },
      keyframes: {
        'accordion-down': {
          from: { height: '0' },
          to: { height: 'var(--radix-accordion-content-height)' },
        },
        'accordion-up': {
          from: { height: 'var(--radix-accordion-content-height)' },
          to: { height: '0' },
        },
        'fade-in': {
          '0%': { opacity: '0' },
          '100%': { opacity: '1' },
        },
        'slide-in': {
          '0%': { transform: 'translateX(-100%)' },
          '100%': { transform: 'translateX(0)' },
        },
        'bounce-subtle': {
          '0%, 100%': { transform: 'translateY(0)' },
          '50%': { transform: 'translateY(-5px)' },
        },
      },
      boxShadow: {
        'fleet': '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
        'fleet-lg': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
      },
      backdropBlur: {
        xs: '2px',
      },
    },
  },
  plugins: [
    forms,
    typography,
    require('tailwindcss-animate'),
    // Custom plugin for fleet-specific utilities
    function({ addUtilities, theme }) {
      const newUtilities = {
        '.text-balance': {
          'text-wrap': 'balance',
        },
        '.bg-grid': {
          'background-image': `url("data:image/svg+xml,%3csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3e%3cg fill='none' fill-rule='evenodd'%3e%3cg fill='%23e5e7eb' fill-opacity='0.4'%3e%3ccircle cx='30' cy='30' r='1.5'/%3e%3c/g%3e%3c/g%3e%3c/svg%3e")`,
        },
        '.scrollbar-thin': {
          'scrollbar-width': 'thin',
          'scrollbar-color': `${theme('colors.gray.400')} ${theme('colors.gray.100')}`,
        },
        '.scrollbar-thin::-webkit-scrollbar': {
          width: '6px',
        },
        '.scrollbar-thin::-webkit-scrollbar-track': {
          background: theme('colors.gray.100'),
        },
        '.scrollbar-thin::-webkit-scrollbar-thumb': {
          background: theme('colors.gray.400'),
          'border-radius': '3px',
        },
        '.scrollbar-thin::-webkit-scrollbar-thumb:hover': {
          background: theme('colors.gray.500'),
        },
      }
      addUtilities(newUtilities)
    },
  ],
}