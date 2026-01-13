<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen flex flex-col items-center bg-dark-bg pt-6 sm:justify-center sm:pt-0 relative overflow-hidden">
        <!-- Cyberpunk Grid Background -->
        <div class="fixed inset-0 pointer-events-none">
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: linear-gradient(rgba(58, 245, 255, 0.5) 1px, transparent 1px), linear-gradient(90deg, rgba(58, 245, 255, 0.5) 1px, transparent 1px); background-size: 50px 50px;">
            </div>
            <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 via-transparent to-dark-accent-magenta/5"></div>
        </div>

        <!-- Logo -->
        <div class="relative z-10">
            <Link href="/" class="flex items-center gap-3 group">
                <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-dark-accent-cyan to-dark-accent-magenta p-[2px]">
                    <div class="w-full h-full rounded-[10px] bg-dark-bg-surface flex items-center justify-center">
                        <svg viewBox="0 0 24 24" class="w-10 h-10 text-dark-accent-cyan" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>
            </Link>
        </div>

        <!-- Card -->
        <div class="relative z-10 mt-6 w-full overflow-hidden bg-dark-bg-surface/80 backdrop-blur-xl px-8 py-6 shadow-2xl shadow-dark-accent-cyan/10 sm:max-w-md sm:rounded-2xl border border-dark-border-subtle">
            <!-- Top accent line -->
            <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-dark-accent-cyan/50 to-transparent"></div>

            <slot />
        </div>
    </div>
</template>
