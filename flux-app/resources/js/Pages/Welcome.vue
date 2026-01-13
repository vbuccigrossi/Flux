<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
    laravelVersion: string;
    phpVersion: string;
}>();
</script>

<template>
    <Head title="Welcome to Flux" />
    <div class="min-h-screen bg-dark-bg text-dark-text-primary flex flex-col relative overflow-hidden">
        <!-- Cyberpunk Grid Background -->
        <div class="fixed inset-0 pointer-events-none">
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: linear-gradient(rgba(58, 245, 255, 0.5) 1px, transparent 1px), linear-gradient(90deg, rgba(58, 245, 255, 0.5) 1px, transparent 1px); background-size: 50px 50px;">
            </div>
            <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 via-transparent to-dark-accent-magenta/5"></div>
        </div>

        <!-- Header -->
        <header class="relative z-10 border-b border-dark-border-subtle bg-dark-bg-surface/80 backdrop-blur-xl">
            <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                    <Link href="/" class="flex items-center gap-3 group">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-dark-accent-cyan to-dark-accent-magenta p-[1px]">
                            <div class="w-full h-full rounded-[7px] bg-dark-bg-surface flex items-center justify-center">
                                <svg viewBox="0 0 24 24" class="w-6 h-6 text-dark-accent-cyan" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </div>
                        <span class="text-2xl font-bold text-dark-text-primary tracking-wide group-hover:text-dark-accent-cyan transition-colors">FLUX</span>
                    </Link>
                    <nav v-if="canLogin" class="flex gap-3">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="px-4 py-2 text-sm font-medium text-dark-text-secondary hover:text-dark-accent-cyan transition-colors"
                        >
                            Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="px-4 py-2 text-sm font-medium text-dark-text-secondary hover:text-dark-accent-cyan transition-colors"
                            >
                                Log in
                            </Link>
                            <Link
                                v-if="canRegister"
                                :href="route('register')"
                                class="px-4 py-2 text-sm font-medium bg-dark-accent-cyan text-dark-bg rounded-lg hover:bg-dark-accent-cyan/90 transition-colors"
                            >
                                Register
                            </Link>
                        </template>
                    </nav>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-16">
            <div class="max-w-4xl text-center">
                <!-- Glowing title -->
                <div class="mb-8">
                    <h2 class="text-5xl md:text-6xl font-bold mb-2 bg-gradient-to-r from-dark-accent-cyan via-dark-accent-magenta to-dark-accent-cyan bg-clip-text text-transparent animate-pulse">
                        Welcome to Flux
                    </h2>
                    <div class="h-1 w-48 mx-auto bg-gradient-to-r from-transparent via-dark-accent-cyan to-transparent"></div>
                </div>

                <p class="text-xl text-dark-text-secondary mb-4">
                    Your modern ticketing system for software development teams.
                </p>
                <p class="text-lg text-dark-text-muted mb-12 max-w-2xl mx-auto">
                    Manage teams, projects, tickets, boards, cycles, roadmaps, and more with a sleek, cyberpunk-inspired interface.
                </p>

                <div v-if="!$page.props.auth.user" class="flex gap-4 justify-center mb-16">
                    <Link
                        :href="route('login')"
                        class="group relative px-8 py-3 text-lg font-medium border border-dark-accent-cyan text-dark-accent-cyan rounded-lg overflow-hidden transition-all hover:shadow-[0_0_20px_rgba(58,245,255,0.3)]"
                    >
                        <span class="relative z-10">Log in</span>
                        <div class="absolute inset-0 bg-dark-accent-cyan/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="px-8 py-3 text-lg font-medium bg-dark-accent-cyan text-dark-bg rounded-lg hover:bg-dark-accent-cyan/90 transition-all shadow-[0_0_20px_rgba(58,245,255,0.2)] hover:shadow-[0_0_30px_rgba(58,245,255,0.4)]"
                    >
                        Get Started
                    </Link>
                </div>
                <div v-else class="mb-16">
                    <Link
                        :href="route('dashboard')"
                        class="inline-block px-8 py-3 text-lg font-medium bg-dark-accent-cyan text-dark-bg rounded-lg hover:bg-dark-accent-cyan/90 transition-all shadow-[0_0_20px_rgba(58,245,255,0.2)] hover:shadow-[0_0_30px_rgba(58,245,255,0.4)]"
                    >
                        Go to Dashboard
                    </Link>
                </div>

                <!-- Features Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="group relative bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl p-6 hover:border-dark-accent-cyan/30 transition-all overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-lg bg-dark-accent-cyan/10 flex items-center justify-center mb-4 mx-auto">
                                <svg class="w-6 h-6 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-dark-accent-cyan mb-2">Team Collaboration</h3>
                            <p class="text-dark-text-muted text-sm">
                                Create teams, manage members, and collaborate on projects together.
                            </p>
                        </div>
                    </div>
                    <div class="group relative bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl p-6 hover:border-dark-accent-magenta/30 transition-all overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-magenta/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-lg bg-dark-accent-magenta/10 flex items-center justify-center mb-4 mx-auto">
                                <svg class="w-6 h-6 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-dark-accent-magenta mb-2">Kanban Boards</h3>
                            <p class="text-dark-text-muted text-sm">
                                Visualize your workflow with customizable boards and drag-and-drop tickets.
                            </p>
                        </div>
                    </div>
                    <div class="group relative bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl p-6 hover:border-dark-accent-yellow/30 transition-all overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-yellow/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="w-12 h-12 rounded-lg bg-dark-accent-yellow/10 flex items-center justify-center mb-4 mx-auto">
                                <svg class="w-6 h-6 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-dark-accent-yellow mb-2">Git Integration</h3>
                            <p class="text-dark-text-muted text-sm">
                                Link PRs and commits to tickets, track development progress seamlessly.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="relative z-10 border-t border-dark-border-subtle bg-dark-bg-surface/50 backdrop-blur-sm py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-center text-dark-text-muted text-sm font-mono">
                    FLUX v3.0 | Laravel v{{ laravelVersion }} | PHP v{{ phpVersion }}
                </p>
            </div>
        </footer>
    </div>
</template>
