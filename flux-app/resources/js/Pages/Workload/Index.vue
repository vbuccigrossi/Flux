<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

interface Team {
    id: number;
    name: string;
}

interface Project {
    id: number;
    name: string;
    key: string;
    team: Team;
}

interface Cycle {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
}

interface Ticket {
    id: number;
    display_id: string;
    title: string;
    estimate: number;
    status: string;
    type: string;
}

interface WorkloadItem {
    user: {
        id: number;
        name: string;
        email: string;
    };
    capacity: number;
    assigned: number;
    utilization: number;
    status: 'under' | 'at' | 'over';
    tickets: Ticket[];
}

const props = defineProps<{
    project: Project;
    cycles: Cycle[];
    selectedCycle: Cycle | null;
    workloadData: WorkloadItem[];
}>();

const expandedUsers = ref<Set<number>>(new Set());

const toggleUserExpand = (userId: number) => {
    if (expandedUsers.value.has(userId)) {
        expandedUsers.value.delete(userId);
    } else {
        expandedUsers.value.add(userId);
    }
};

const isExpanded = (userId: number) => expandedUsers.value.has(userId);

const changeCycle = (cycleId: number) => {
    router.get(route('workload.index', { project: props.project.id, cycle_id: cycleId }));
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'over':
            return 'border-status-error bg-status-error bg-opacity-10';
        case 'at':
            return 'border-status-warning bg-status-warning bg-opacity-5';
        case 'under':
        default:
            return 'border-border-subtle bg-bg-elevated';
    }
};

const getBarColor = (status: string) => {
    switch (status) {
        case 'over':
            return 'bg-status-error';
        case 'at':
            return 'bg-status-warning';
        case 'under':
        default:
            return 'bg-status-success';
    }
};

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'text-accent-magenta';
        case 'story':
            return 'text-accent-cyan';
        case 'task':
            return 'text-status-warning';
        case 'bug':
            return 'text-status-error';
        default:
            return 'text-text-muted';
    }
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="`Workload - ${project.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <Link
                    :href="route('projects.show', project.id)"
                    class="text-text-muted hover:text-accent-cyan transition-colors text-sm mb-1 inline-block"
                >
                    ← Back to {{ project.name }}
                </Link>
                <h2 class="font-semibold text-xl text-text-primary leading-tight">
                    Workload - {{ project.name }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Filter Bar -->
                <div class="bg-bg-surface rounded-lg border border-border-subtle p-4 mb-6">
                    <div class="flex items-center gap-4">
                        <label class="text-sm font-medium text-text-primary">
                            Cycle:
                        </label>
                        <select
                            v-if="cycles.length > 0"
                            :value="selectedCycle?.id"
                            @change="changeCycle(parseInt(($event.target as HTMLSelectElement).value))"
                            class="px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                        >
                            <option v-for="cycle in cycles" :key="cycle.id" :value="cycle.id">
                                {{ cycle.name }} ({{ formatDate(cycle.start_date) }} - {{ formatDate(cycle.end_date) }})
                            </option>
                        </select>
                        <span v-else class="text-text-muted text-sm">No cycles available</span>
                    </div>
                </div>

                <!-- Workload Data -->
                <div v-if="selectedCycle && workloadData.length > 0">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div
                            v-for="item in workloadData"
                            :key="item.user.id"
                            class="rounded-lg border-2 p-4 transition-all"
                            :class="getStatusColor(item.status)"
                        >
                            <!-- User Header -->
                            <div class="mb-4">
                                <div class="flex items-center gap-3 mb-2">
                                    <div class="w-12 h-12 rounded-full bg-accent-cyan bg-opacity-20 flex items-center justify-center">
                                        <span class="text-accent-cyan font-bold text-lg">
                                            {{ item.user.name.charAt(0).toUpperCase() }}
                                        </span>
                                    </div>
                                    <div>
                                        <h3 class="text-text-primary font-semibold">{{ item.user.name }}</h3>
                                        <p class="text-text-muted text-xs">{{ item.user.email }}</p>
                                    </div>
                                </div>

                                <!-- Big Number Display -->
                                <div class="text-center py-3">
                                    <div class="text-3xl font-bold text-text-primary">
                                        <span>{{ item.assigned }}</span>
                                        <span class="text-text-muted"> / </span>
                                        <span>{{ item.capacity }}</span>
                                        <span class="text-lg text-text-muted ml-1">pts</span>
                                    </div>
                                    <div class="text-sm text-text-muted mt-1">
                                        {{ item.utilization }}% utilized
                                    </div>
                                </div>

                                <!-- Capacity Bar -->
                                <div class="w-full bg-bg-app rounded-full h-3 overflow-hidden">
                                    <div
                                        class="h-full transition-all"
                                        :class="getBarColor(item.status)"
                                        :style="{ width: Math.min(item.utilization, 100) + '%' }"
                                    ></div>
                                </div>

                                <!-- Status Indicator -->
                                <div class="text-center mt-2">
                                    <span
                                        v-if="item.status === 'over'"
                                        class="text-status-error text-xs font-medium"
                                    >
                                        ⚠ Overloaded
                                    </span>
                                    <span
                                        v-else-if="item.status === 'at'"
                                        class="text-status-warning text-xs font-medium"
                                    >
                                        ⚡ At Capacity
                                    </span>
                                    <span
                                        v-else
                                        class="text-status-success text-xs font-medium"
                                    >
                                        ✓ Under Capacity
                                    </span>
                                </div>
                            </div>

                            <!-- Tickets List -->
                            <div v-if="item.tickets.length > 0" class="border-t border-border-subtle pt-3">
                                <button
                                    @click="toggleUserExpand(item.user.id)"
                                    class="w-full flex items-center justify-between text-sm text-text-secondary hover:text-accent-cyan transition-colors"
                                >
                                    <span>{{ item.tickets.length }} ticket(s)</span>
                                    <span>{{ isExpanded(item.user.id) ? '▼' : '▶' }}</span>
                                </button>

                                <div v-if="isExpanded(item.user.id)" class="mt-3 space-y-2">
                                    <Link
                                        v-for="ticket in item.tickets"
                                        :key="ticket.id"
                                        :href="route('tickets.show', ticket.id)"
                                        class="block bg-bg-app rounded p-2 hover:border-accent-cyan border border-border-subtle transition-all"
                                    >
                                        <div class="flex items-center justify-between">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="text-xs font-mono"
                                                        :class="getTypeColor(ticket.type)"
                                                    >
                                                        {{ ticket.display_id }}
                                                    </span>
                                                </div>
                                                <p class="text-text-primary text-sm truncate">
                                                    {{ ticket.title }}
                                                </p>
                                            </div>
                                            <div class="text-accent-cyan font-semibold text-sm ml-2">
                                                {{ ticket.estimate || 0 }} pts
                                            </div>
                                        </div>
                                    </Link>
                                </div>
                            </div>
                            <div v-else class="text-center text-text-muted text-sm py-3 border-t border-border-subtle">
                                No tickets assigned
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty States -->
                <div v-else-if="!selectedCycle" class="text-center py-12 bg-bg-surface rounded-lg border border-border-subtle">
                    <p class="text-text-muted mb-4">No cycle selected</p>
                    <Link
                        :href="route('cycles.index', project.id)"
                        class="text-accent-cyan hover:underline"
                    >
                        Create a cycle to view workload
                    </Link>
                </div>

                <div v-else class="text-center py-12 bg-bg-surface rounded-lg border border-border-subtle">
                    <p class="text-text-muted">No team members found</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
