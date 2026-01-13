import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    // Safelist ensures these classes are always included even when dynamically generated
    safelist: [
        // Dark theme background colors
        'bg-dark-bg',
        'bg-dark-bg-surface',
        'bg-dark-bg-elevated',
        // Dark theme text colors
        'text-dark-text-primary',
        'text-dark-text-secondary',
        'text-dark-text-muted',
        // Dark theme border colors
        'border-dark-border-subtle',
        'border-dark-border-strong',
        // Dark theme accent colors
        'bg-dark-accent-cyan',
        'bg-dark-accent-magenta',
        'bg-dark-accent-yellow',
        'text-dark-accent-cyan',
        'text-dark-accent-magenta',
        'text-dark-accent-yellow',
        'border-dark-accent-cyan',
        'border-dark-accent-magenta',
        'border-dark-accent-yellow',
        // Dark theme status colors
        'bg-dark-status-success',
        'bg-dark-status-warning',
        'bg-dark-status-danger',
        'bg-dark-status-info',
        'text-dark-status-success',
        'text-dark-status-warning',
        'text-dark-status-danger',
        'text-dark-status-info',
        'border-dark-status-success',
        'border-dark-status-warning',
        'border-dark-status-danger',
        'border-dark-status-info',
        // Opacity variants used in kanban
        'bg-dark-accent-cyan/10',
        'bg-dark-accent-magenta/10',
        'bg-dark-accent-yellow/10',
        'bg-dark-status-success/10',
        'bg-dark-status-danger/10',
        'bg-dark-text-secondary/10',
        'border-dark-accent-cyan/20',
        'border-dark-accent-cyan/30',
        'border-dark-accent-magenta/20',
        'border-dark-accent-magenta/30',
        'border-dark-accent-yellow/30',
        'border-dark-status-success/20',
        'border-dark-status-success/30',
        'border-dark-status-danger/20',
        'border-dark-status-danger/30',
        'border-dark-text-secondary/20',
        'border-dark-text-secondary/30',
        // Light theme equivalents
        'bg-light-bg',
        'bg-light-bg-surface',
        'bg-light-bg-elevated',
        'text-light-text-primary',
        'text-light-text-secondary',
        'text-light-text-muted',
        'border-light-border-subtle',
        'bg-light-accent-cyan',
        'bg-light-status-success',
        'bg-light-status-danger',
        'text-light-accent-cyan',
        'text-light-status-success',
        'text-light-status-danger',
    ],

    darkMode: 'class', // Enable class-based dark mode

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Light Mode Colors
                light: {
                    bg: {
                        DEFAULT: '#F5F7FA',
                        surface: '#FFFFFF',
                        elevated: '#F9FAFB',
                    },
                    border: {
                        subtle: '#E2E8F0',
                        strong: '#CBD5E1',
                    },
                    text: {
                        primary: '#0F172A',
                        secondary: '#475569',
                        muted: '#64748B',
                    },
                    accent: {
                        cyan: '#0891B2',
                        magenta: '#DB2777',
                        yellow: '#D97706',
                    },
                    status: {
                        success: '#059669',
                        warning: '#D97706',
                        danger: '#DC2626',
                        info: '#0284C7',
                    },
                },
                // Dark Mode Colors (Cyberpunk Theme)
                dark: {
                    bg: {
                        DEFAULT: '#050814',
                        surface: '#0B1020',
                        elevated: '#11172A',
                    },
                    border: {
                        subtle: '#1D2336',
                        strong: '#2C3450',
                    },
                    text: {
                        primary: '#E6ECFF',
                        secondary: '#9CA6C1',
                        muted: '#6B7390',
                    },
                    accent: {
                        cyan: '#3AF5FF',
                        magenta: '#FF3BC5',
                        yellow: '#FFE66D',
                    },
                    status: {
                        success: '#37F5A1',
                        warning: '#FFC94A',
                        danger: '#FF4B4B',
                        info: '#3A8BFF',
                    },
                },
            },
            boxShadow: {
                'glow-cyan': '0 0 16px rgba(58, 245, 255, 0.35)',
                'glow-magenta': '0 0 16px rgba(255, 59, 197, 0.35)',
            },
        },
    },

    plugins: [forms],
};
