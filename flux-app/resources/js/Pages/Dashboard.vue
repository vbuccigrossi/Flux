<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

interface Team {
    id: number;
    name: string;
    slug: string;
    projects_count: number;
}

interface Project {
    id: number;
    name: string;
    key: string;
}

interface User {
    id: number;
    name: string;
    email: string;
}

interface Ticket {
    id: number;
    title: string;
    key: string;
    status: string;
    priority: string;
    updated_at: string;
    project: Project;
    assignee?: User;
    reporter?: User;
}

defineProps<{
    teams: Team[];
    assignedTickets: Ticket[];
    recentActivity: Ticket[];
}>();

const getPriorityColor = (priority: string) => {
    switch (priority) {
        case 'urgent': return 'text-dark-status-danger';
        case 'high': return 'text-dark-status-warning';
        case 'medium': return 'text-dark-accent-cyan';
        default: return 'text-dark-text-muted';
    }
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'done': return 'bg-dark-status-success/20 text-dark-status-success border-dark-status-success/30';
        case 'in_progress': return 'bg-dark-accent-cyan/20 text-dark-accent-cyan border-dark-accent-cyan/30';
        case 'in_review': return 'bg-dark-accent-magenta/20 text-dark-accent-magenta border-dark-accent-magenta/30';
        default: return 'bg-dark-text-muted/20 text-dark-text-muted border-dark-text-muted/30';
    }
};

const formatStatus = (status: string) => {
    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const timeAgo = (date: string) => {
    const now = new Date();
    const then = new Date(date);
    const diff = Math.floor((now.getTime() - then.getTime()) / 1000);

    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
    return then.toLocaleDateString();
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full bg-dark-accent-cyan animate-pulse shadow-glow-cyan"></div>
                <h1 class="text-xl font-bold text-dark-text-primary">Command Center</h1>
            </div>
        </template>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-cyan/30 p-5 transition-all">
                <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative">
                    <p class="text-dark-text-muted text-sm mb-1">Assigned Issues</p>
                    <p class="text-3xl font-bold text-dark-text-primary">{{ assignedTickets.length }}</p>
                </div>
                <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-accent-cyan/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>

            <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-magenta/30 p-5 transition-all">
                <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-magenta/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative">
                    <p class="text-dark-text-muted text-sm mb-1">In Progress</p>
                    <p class="text-3xl font-bold text-dark-text-primary">{{ assignedTickets.filter(t => t.status === 'in_progress').length }}</p>
                </div>
                <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-accent-magenta/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
            </div>

            <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-status-success/30 p-5 transition-all">
                <div class="absolute inset-0 bg-gradient-to-br from-dark-status-success/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative">
                    <p class="text-dark-text-muted text-sm mb-1">Completed</p>
                    <p class="text-3xl font-bold text-dark-text-primary">{{ assignedTickets.filter(t => t.status === 'done').length }}</p>
                </div>
                <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-status-success/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-dark-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-yellow/30 p-5 transition-all">
                <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-yellow/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                <div class="relative">
                    <p class="text-dark-text-muted text-sm mb-1">Teams</p>
                    <p class="text-3xl font-bold text-dark-text-primary">{{ teams.length }}</p>
                </div>
                <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-accent-yellow/10 flex items-center justify-center">
                    <svg class="w-5 h-5 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <!-- Assigned Issues - Primary Focus -->
            <div class="xl:col-span-2">
                <div class="rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle overflow-hidden">
                    <!-- Header with glow effect -->
                    <div class="relative px-6 py-4 border-b border-dark-border-subtle">
                        <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-dark-accent-cyan/50 to-transparent"></div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-dark-accent-cyan/10 flex items-center justify-center">
                                    <svg class="w-4 h-4 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                </div>
                                <h2 class="text-lg font-semibold text-dark-text-primary">My Issues</h2>
                            </div>
                            <Link
                                :href="route('tickets.index')"
                                class="text-sm text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                            >
                                View all →
                            </Link>
                        </div>
                    </div>

                    <!-- Issue List -->
                    <div v-if="assignedTickets.length === 0" class="px-6 py-16 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-dark-bg-elevated flex items-center justify-center">
                            <svg class="w-8 h-8 text-dark-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <p class="text-dark-text-secondary font-medium mb-1">All caught up!</p>
                        <p class="text-dark-text-muted text-sm">No issues assigned to you right now.</p>
                    </div>

                    <div v-else class="divide-y divide-dark-border-subtle">
                        <Link
                            v-for="ticket in assignedTickets.slice(0, 8)"
                            :key="ticket.id"
                            :href="route('tickets.show', ticket.id)"
                            class="group flex items-center gap-4 px-6 py-4 hover:bg-dark-bg-elevated/50 transition-all"
                        >
                            <!-- Priority indicator -->
                            <div :class="[
                                'w-1 h-10 rounded-full',
                                ticket.priority === 'urgent' ? 'bg-dark-status-danger' :
                                ticket.priority === 'high' ? 'bg-dark-status-warning' :
                                ticket.priority === 'medium' ? 'bg-dark-accent-cyan' : 'bg-dark-text-muted'
                            ]"></div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="font-mono text-xs text-dark-accent-cyan">{{ ticket.key }}</span>
                                    <span :class="['text-xs px-2 py-0.5 rounded-full border', getStatusColor(ticket.status)]">
                                        {{ formatStatus(ticket.status) }}
                                    </span>
                                </div>
                                <p class="text-sm text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors truncate">
                                    {{ ticket.title }}
                                </p>
                                <p class="text-xs text-dark-text-muted mt-1">
                                    {{ ticket.project.name }} • Updated {{ timeAgo(ticket.updated_at) }}
                                </p>
                            </div>

                            <!-- Arrow -->
                            <svg class="w-5 h-5 text-dark-text-muted group-hover:text-dark-accent-cyan group-hover:translate-x-1 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7" />
                            </svg>
                        </Link>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="mt-6 rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle overflow-hidden">
                    <div class="relative px-6 py-4 border-b border-dark-border-subtle">
                        <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-dark-accent-magenta/50 to-transparent"></div>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-dark-accent-magenta/10 flex items-center justify-center">
                                <svg class="w-4 h-4 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h2 class="text-lg font-semibold text-dark-text-primary">Recent Activity</h2>
                        </div>
                    </div>

                    <div v-if="recentActivity.length === 0" class="px-6 py-12 text-center">
                        <p class="text-dark-text-muted text-sm">No recent activity to show.</p>
                    </div>

                    <div v-else class="divide-y divide-dark-border-subtle">
                        <Link
                            v-for="ticket in recentActivity.slice(0, 5)"
                            :key="ticket.id"
                            :href="route('tickets.show', ticket.id)"
                            class="group flex items-center gap-4 px-6 py-3 hover:bg-dark-bg-elevated/50 transition-all"
                        >
                            <div class="w-8 h-8 rounded-full bg-dark-bg-elevated flex items-center justify-center text-xs font-semibold text-dark-accent-cyan">
                                {{ ticket.assignee?.name?.charAt(0) || '?' }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-dark-text-primary truncate group-hover:text-dark-accent-magenta transition-colors">
                                    {{ ticket.title }}
                                </p>
                                <p class="text-xs text-dark-text-muted">
                                    {{ ticket.key }} • {{ timeAgo(ticket.updated_at) }}
                                </p>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Quick Actions -->
                <div class="rounded-xl bg-gradient-to-br from-dark-accent-cyan/10 via-dark-bg-surface/50 to-dark-accent-magenta/10 backdrop-blur-sm border border-dark-border-subtle p-6">
                    <h3 class="text-sm font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Quick Actions
                    </h3>
                    <div class="space-y-2">
                        <Link
                            :href="route('tickets.create')"
                            class="flex items-center gap-3 px-4 py-3 rounded-lg bg-dark-accent-cyan/10 border border-dark-accent-cyan/20 text-dark-accent-cyan hover:bg-dark-accent-cyan/20 hover:border-dark-accent-cyan/40 transition-all group"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="font-medium">Create New Issue</span>
                        </Link>
                        <Link
                            :href="route('teams.create')"
                            class="flex items-center gap-3 px-4 py-3 rounded-lg bg-dark-bg-elevated/50 border border-dark-border-subtle text-dark-text-secondary hover:text-dark-text-primary hover:border-dark-accent-cyan/30 transition-all"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Create Team</span>
                        </Link>
                    </div>
                </div>

                <!-- Teams List -->
                <div class="rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle overflow-hidden">
                    <div class="px-6 py-4 border-b border-dark-border-subtle flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-dark-text-primary flex items-center gap-2">
                            <svg class="w-4 h-4 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            Your Teams
                        </h3>
                        <Link
                            :href="route('teams.index')"
                            class="text-xs text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                        >
                            View all
                        </Link>
                    </div>

                    <div v-if="teams.length === 0" class="px-6 py-8 text-center">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-dark-bg-elevated flex items-center justify-center">
                            <svg class="w-6 h-6 text-dark-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <p class="text-dark-text-secondary text-sm font-medium mb-1">No teams yet</p>
                        <p class="text-dark-text-muted text-xs mb-4">Create your first team to get started</p>
                        <Link
                            :href="route('teams.create')"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-dark-accent-cyan text-dark-bg font-medium text-sm hover:bg-dark-accent-cyan/90 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Create Team
                        </Link>
                    </div>

                    <div v-else class="divide-y divide-dark-border-subtle">
                        <Link
                            v-for="team in teams"
                            :key="team.id"
                            :href="route('teams.show', team.id)"
                            class="group flex items-center gap-4 px-6 py-4 hover:bg-dark-bg-elevated/50 transition-all"
                        >
                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-sm font-bold text-dark-accent-cyan">
                                {{ team.name.charAt(0) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors truncate">
                                    {{ team.name }}
                                </p>
                                <p class="text-xs text-dark-text-muted">
                                    {{ team.projects_count }} {{ team.projects_count === 1 ? 'project' : 'projects' }}
                                </p>
                            </div>
                            <svg class="w-4 h-4 text-dark-text-muted group-hover:text-dark-accent-cyan group-hover:translate-x-1 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </Link>
                    </div>
                </div>

                <!-- System Status (cyberpunk flair) -->
                <div class="rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle p-6">
                    <h3 class="text-sm font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full bg-dark-status-success animate-pulse"></div>
                        System Status
                    </h3>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-dark-text-muted">Database</span>
                            <span class="text-dark-status-success">Operational</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-dark-text-muted">API</span>
                            <span class="text-dark-status-success">Operational</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-dark-text-muted">Sync</span>
                            <span class="text-dark-status-success">Real-time</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-dark-border-subtle">
                        <p class="text-xs text-dark-text-muted font-mono">FLUX v3.0 • Node Online</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
