<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Project {
    id: number;
    name: string;
    key: string;
}

interface User {
    id: number;
    name: string;
}

interface Label {
    id: number;
    name: string;
    color: string;
}

interface Ticket {
    id: number;
    title: string;
    display_id: string;
    type: string;
    status: string;
    priority: string;
    assignee: User | null;
    labels: Label[];
}

interface Cycle {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    goal: string | null;
    status: string;
    tickets: Ticket[];
}

interface Stats {
    total_points: number;
    completed_points: number;
    completion_percentage: number;
    ticket_counts: {
        total: number;
        to_do: number;
        in_progress: number;
        done: number;
    };
}

interface BurndownIdealPoint {
    date: string;
    value: number;
}

interface BurndownActualPoint {
    date: string;
    remaining_points: number;
    completed_points: number;
    remaining_tickets: number;
    completed_tickets: number;
}

interface BurndownData {
    labels: string[];
    ideal: BurndownIdealPoint[];
    actual: BurndownActualPoint[];
    total_points: number;
    start_date: string;
    end_date: string;
}

const props = defineProps<{
    project: Project;
    cycle: Cycle;
    stats: Stats;
    burndownData: BurndownData;
}>();

// Burndown chart dimensions
const chartWidth = 800;
const chartHeight = 400;
const padding = { top: 40, right: 40, bottom: 60, left: 60 };
const innerWidth = chartWidth - padding.left - padding.right;
const innerHeight = chartHeight - padding.top - padding.bottom;

// Chart mode toggle
const chartMode = ref<'points' | 'tickets'>('points');

// Calculate scales
const maxValue = computed(() => {
    if (chartMode.value === 'points') {
        return props.burndownData.total_points || 10;
    }
    return props.stats.ticket_counts.total || 10;
});

const xScale = (index: number) => {
    const totalPoints = props.burndownData.labels.length - 1;
    return padding.left + (index / Math.max(totalPoints, 1)) * innerWidth;
};

const yScale = (value: number) => {
    return padding.top + innerHeight - (value / maxValue.value) * innerHeight;
};

// Generate ideal line path
const idealLinePath = computed(() => {
    const points = props.burndownData.ideal.map((point, index) => {
        const x = xScale(index);
        const y = yScale(point.value);
        return `${index === 0 ? 'M' : 'L'} ${x} ${y}`;
    });
    return points.join(' ');
});

// Generate actual line path (based on mode)
const actualLinePath = computed(() => {
    if (props.burndownData.actual.length === 0) return '';

    // Map actual data to indices based on dates
    const dateToIndex = new Map<string, number>();
    props.burndownData.ideal.forEach((point, index) => {
        dateToIndex.set(point.date, index);
    });

    const points = props.burndownData.actual
        .filter(point => dateToIndex.has(point.date))
        .map(point => {
            const index = dateToIndex.get(point.date)!;
            const x = xScale(index);
            const value = chartMode.value === 'points'
                ? point.remaining_points
                : point.remaining_tickets;
            const y = yScale(value);
            return { x, y };
        });

    if (points.length === 0) return '';

    return points.map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x} ${p.y}`).join(' ');
});

// Get actual data points for circles
const actualDataPoints = computed(() => {
    const dateToIndex = new Map<string, number>();
    props.burndownData.ideal.forEach((point, index) => {
        dateToIndex.set(point.date, index);
    });

    return props.burndownData.actual
        .filter(point => dateToIndex.has(point.date))
        .map(point => {
            const index = dateToIndex.get(point.date)!;
            const x = xScale(index);
            const value = chartMode.value === 'points'
                ? point.remaining_points
                : point.remaining_tickets;
            const y = yScale(value);
            return {
                x,
                y,
                date: point.date,
                remainingPoints: point.remaining_points,
                completedPoints: point.completed_points,
                remainingTickets: point.remaining_tickets,
                completedTickets: point.completed_tickets,
            };
        });
});

// Y-axis ticks
const yTicks = computed(() => {
    const ticks = [];
    const tickCount = 5;
    for (let i = 0; i <= tickCount; i++) {
        const value = (maxValue.value / tickCount) * i;
        ticks.push({
            value: Math.round(value * 10) / 10,
            y: yScale(value),
        });
    }
    return ticks;
});

// X-axis labels (show every nth label to avoid overlap)
const xLabels = computed(() => {
    const labels = props.burndownData.labels;
    const step = Math.max(1, Math.ceil(labels.length / 10));
    return labels
        .filter((_, i) => i % step === 0 || i === labels.length - 1)
        .map((label, i) => ({
            label,
            x: xScale(props.burndownData.labels.indexOf(label)),
        }));
});

// Tooltip state
const tooltip = ref<{
    show: boolean;
    x: number;
    y: number;
    date: string;
    remainingPoints: number;
    completedPoints: number;
    remainingTickets: number;
    completedTickets: number;
}>({
    show: false,
    x: 0,
    y: 0,
    date: '',
    remainingPoints: 0,
    completedPoints: 0,
    remainingTickets: 0,
    completedTickets: 0,
});

const showTooltip = (point: typeof actualDataPoints.value[0], event: MouseEvent) => {
    tooltip.value = {
        show: true,
        x: event.offsetX,
        y: event.offsetY,
        date: point.date,
        remainingPoints: point.remainingPoints,
        completedPoints: point.completedPoints,
        remainingTickets: point.remainingTickets,
        completedTickets: point.completedTickets,
    };
};

const hideTooltip = () => {
    tooltip.value.show = false;
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'done':
            return 'bg-dark-status-success/10 text-dark-status-success border border-dark-status-success/30';
        case 'in_progress':
            return 'bg-dark-accent-cyan/10 text-dark-accent-cyan border border-dark-accent-cyan/30';
        case 'in_review':
            return 'bg-dark-accent-magenta/10 text-dark-accent-magenta border border-dark-accent-magenta/30';
        case 'blocked':
            return 'bg-dark-status-danger/10 text-dark-status-danger border border-dark-status-danger/30';
        default:
            return 'bg-dark-bg-elevated text-dark-text-secondary border border-dark-border-subtle';
    }
};

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'text-dark-accent-magenta border-dark-accent-magenta';
        case 'story':
            return 'text-dark-accent-cyan border-dark-accent-cyan';
        case 'task':
            return 'text-dark-accent-yellow border-dark-accent-yellow';
        case 'bug':
            return 'text-dark-status-danger border-dark-status-danger';
        default:
            return 'text-dark-text-secondary border-dark-border-subtle';
    }
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const formatStatus = (status: string) => {
    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const getCycleStatusColor = (status: string) => {
    switch (status) {
        case 'active':
            return 'bg-dark-accent-cyan text-dark-bg';
        case 'completed':
            return 'bg-dark-status-success text-white';
        case 'planned':
            return 'bg-dark-bg-elevated text-dark-text-secondary border border-dark-border-subtle';
        default:
            return 'bg-dark-bg-elevated text-dark-text-secondary';
    }
};
</script>

<template>
    <Head :title="`${cycle.name} - ${project.name}`" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link
                    :href="route('cycles.index', project.id)"
                    class="text-dark-text-secondary hover:text-dark-accent-cyan transition-colors"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div class="relative">
                    <div class="absolute inset-0 bg-dark-accent-magenta/20 blur-xl rounded-full"></div>
                    <div class="relative w-2 h-2 bg-dark-accent-magenta rounded-full animate-pulse"></div>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                            {{ cycle.name }}
                        </h2>
                        <span
                            :class="getCycleStatusColor(cycle.status)"
                            class="px-2 py-0.5 text-xs font-semibold rounded-lg uppercase"
                        >
                            {{ cycle.status }}
                        </span>
                    </div>
                    <p class="text-sm text-dark-text-muted">
                        {{ formatDate(cycle.start_date) }} - {{ formatDate(cycle.end_date) }}
                    </p>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Stats Dashboard -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="p-2 bg-dark-accent-cyan/10 rounded-lg">
                                <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <span class="text-sm text-dark-text-muted">Total Points</span>
                        </div>
                        <div class="text-3xl font-bold text-dark-text-primary">{{ stats.total_points }}</div>
                    </div>
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-status-success/30 transition-colors">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="p-2 bg-dark-status-success/10 rounded-lg">
                                <svg class="w-5 h-5 text-dark-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <span class="text-sm text-dark-text-muted">Completed</span>
                        </div>
                        <div class="text-3xl font-bold text-dark-status-success">{{ stats.completed_points }}</div>
                    </div>
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-magenta/30 transition-colors">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="p-2 bg-dark-accent-magenta/10 rounded-lg">
                                <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                            <span class="text-sm text-dark-text-muted">Progress</span>
                        </div>
                        <div class="text-3xl font-bold text-dark-accent-magenta">{{ stats.completion_percentage }}%</div>
                        <!-- Progress bar -->
                        <div class="mt-2 h-2 bg-dark-bg-elevated rounded-full overflow-hidden">
                            <div
                                class="h-full bg-gradient-to-r from-dark-accent-magenta to-dark-accent-cyan rounded-full transition-all duration-500"
                                :style="{ width: `${stats.completion_percentage}%` }"
                            ></div>
                        </div>
                    </div>
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-yellow/30 transition-colors">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="p-2 bg-dark-accent-yellow/10 rounded-lg">
                                <svg class="w-5 h-5 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <span class="text-sm text-dark-text-muted">Total Tickets</span>
                        </div>
                        <div class="text-3xl font-bold text-dark-accent-yellow">{{ stats.ticket_counts.total }}</div>
                    </div>
                </div>

                <!-- Burndown Chart -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-dark-text-primary flex items-center gap-2">
                            <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                            </svg>
                            Burndown Chart
                        </h3>
                        <!-- Mode Toggle -->
                        <div class="flex items-center bg-dark-bg-elevated rounded-lg p-1">
                            <button
                                @click="chartMode = 'points'"
                                :class="[
                                    'px-3 py-1 text-sm font-medium rounded-md transition-all',
                                    chartMode === 'points'
                                        ? 'bg-dark-accent-cyan text-dark-bg'
                                        : 'text-dark-text-secondary hover:text-dark-text-primary'
                                ]"
                            >
                                Points
                            </button>
                            <button
                                @click="chartMode = 'tickets'"
                                :class="[
                                    'px-3 py-1 text-sm font-medium rounded-md transition-all',
                                    chartMode === 'tickets'
                                        ? 'bg-dark-accent-cyan text-dark-bg'
                                        : 'text-dark-text-secondary hover:text-dark-text-primary'
                                ]"
                            >
                                Tickets
                            </button>
                        </div>
                    </div>

                    <!-- Chart Legend -->
                    <div class="flex items-center gap-6 mb-4">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-0.5 bg-dark-text-muted"></div>
                            <span class="text-sm text-dark-text-muted">Ideal Burndown</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-0.5 bg-dark-accent-cyan"></div>
                            <span class="text-sm text-dark-text-muted">Actual Progress</span>
                        </div>
                    </div>

                    <!-- SVG Chart -->
                    <div class="relative overflow-x-auto">
                        <svg
                            :width="chartWidth"
                            :height="chartHeight"
                            class="w-full"
                            :viewBox="`0 0 ${chartWidth} ${chartHeight}`"
                            preserveAspectRatio="xMidYMid meet"
                        >
                            <!-- Background grid -->
                            <g class="grid">
                                <!-- Horizontal grid lines -->
                                <line
                                    v-for="tick in yTicks"
                                    :key="tick.value"
                                    :x1="padding.left"
                                    :y1="tick.y"
                                    :x2="padding.left + innerWidth"
                                    :y2="tick.y"
                                    stroke="currentColor"
                                    class="text-dark-border-subtle"
                                    stroke-dasharray="4,4"
                                />
                            </g>

                            <!-- Y-axis -->
                            <g class="y-axis">
                                <line
                                    :x1="padding.left"
                                    :y1="padding.top"
                                    :x2="padding.left"
                                    :y2="padding.top + innerHeight"
                                    stroke="currentColor"
                                    class="text-dark-border-subtle"
                                />
                                <text
                                    v-for="tick in yTicks"
                                    :key="tick.value"
                                    :x="padding.left - 10"
                                    :y="tick.y"
                                    text-anchor="end"
                                    dominant-baseline="middle"
                                    class="text-xs fill-dark-text-muted"
                                >
                                    {{ tick.value }}
                                </text>
                            </g>

                            <!-- X-axis -->
                            <g class="x-axis">
                                <line
                                    :x1="padding.left"
                                    :y1="padding.top + innerHeight"
                                    :x2="padding.left + innerWidth"
                                    :y2="padding.top + innerHeight"
                                    stroke="currentColor"
                                    class="text-dark-border-subtle"
                                />
                                <text
                                    v-for="label in xLabels"
                                    :key="label.label"
                                    :x="label.x"
                                    :y="padding.top + innerHeight + 20"
                                    text-anchor="middle"
                                    class="text-xs fill-dark-text-muted"
                                >
                                    {{ label.label }}
                                </text>
                            </g>

                            <!-- Ideal burndown line -->
                            <path
                                v-if="idealLinePath"
                                :d="idealLinePath"
                                fill="none"
                                stroke="currentColor"
                                class="text-dark-text-muted"
                                stroke-width="2"
                                stroke-dasharray="6,4"
                            />

                            <!-- Actual burndown line -->
                            <path
                                v-if="actualLinePath"
                                :d="actualLinePath"
                                fill="none"
                                stroke="currentColor"
                                class="text-dark-accent-cyan"
                                stroke-width="3"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <!-- Data points -->
                            <g class="data-points">
                                <circle
                                    v-for="(point, index) in actualDataPoints"
                                    :key="index"
                                    :cx="point.x"
                                    :cy="point.y"
                                    r="6"
                                    fill="currentColor"
                                    class="text-dark-accent-cyan cursor-pointer hover:text-dark-accent-magenta transition-colors"
                                    @mouseenter="showTooltip(point, $event)"
                                    @mouseleave="hideTooltip"
                                />
                            </g>
                        </svg>

                        <!-- Tooltip -->
                        <Transition
                            enter-active-class="transition ease-out duration-100"
                            enter-from-class="opacity-0"
                            enter-to-class="opacity-100"
                            leave-active-class="transition ease-in duration-75"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <div
                                v-if="tooltip.show"
                                class="absolute bg-dark-bg-surface border border-dark-border-subtle rounded-lg shadow-xl p-3 pointer-events-none z-10"
                                :style="{ left: `${tooltip.x + 10}px`, top: `${tooltip.y - 80}px` }"
                            >
                                <div class="text-xs text-dark-text-muted mb-2">{{ formatDate(tooltip.date) }}</div>
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="text-sm text-dark-text-secondary">Remaining:</span>
                                        <span class="text-sm font-medium text-dark-accent-cyan">
                                            {{ chartMode === 'points' ? tooltip.remainingPoints : tooltip.remainingTickets }}
                                            {{ chartMode === 'points' ? 'pts' : 'tickets' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="text-sm text-dark-text-secondary">Completed:</span>
                                        <span class="text-sm font-medium text-dark-status-success">
                                            {{ chartMode === 'points' ? tooltip.completedPoints : tooltip.completedTickets }}
                                            {{ chartMode === 'points' ? 'pts' : 'tickets' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </Transition>
                    </div>

                    <!-- Empty state if no data -->
                    <div v-if="actualDataPoints.length === 0" class="text-center py-8 text-dark-text-muted">
                        <svg class="w-12 h-12 mx-auto mb-3 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                        <p>Burndown data will appear as the cycle progresses</p>
                    </div>
                </div>

                <!-- Goal -->
                <div v-if="cycle.goal" class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle mb-6">
                    <h3 class="text-sm font-semibold text-dark-text-primary mb-2 uppercase tracking-wide">Cycle Goal</h3>
                    <p class="text-dark-text-secondary">{{ cycle.goal }}</p>
                </div>

                <!-- Ticket Breakdown -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle mb-6">
                    <h3 class="text-lg font-semibold text-dark-text-primary mb-4">Ticket Breakdown</h3>
                    <div class="grid grid-cols-4 gap-4">
                        <div class="text-center p-4 bg-dark-bg-elevated rounded-xl border border-dark-border-subtle">
                            <div class="text-2xl font-bold text-dark-text-secondary mb-1">{{ stats.ticket_counts.to_do }}</div>
                            <div class="text-sm text-dark-text-muted">To Do</div>
                        </div>
                        <div class="text-center p-4 bg-dark-bg-elevated rounded-xl border border-dark-accent-cyan/30">
                            <div class="text-2xl font-bold text-dark-accent-cyan mb-1">{{ stats.ticket_counts.in_progress }}</div>
                            <div class="text-sm text-dark-text-muted">In Progress</div>
                        </div>
                        <div class="text-center p-4 bg-dark-bg-elevated rounded-xl border border-dark-accent-magenta/30">
                            <div class="text-2xl font-bold text-dark-accent-magenta mb-1">{{ cycle.tickets.filter(t => t.status === 'in_review').length }}</div>
                            <div class="text-sm text-dark-text-muted">In Review</div>
                        </div>
                        <div class="text-center p-4 bg-dark-bg-elevated rounded-xl border border-dark-status-success/30">
                            <div class="text-2xl font-bold text-dark-status-success mb-1">{{ stats.ticket_counts.done }}</div>
                            <div class="text-sm text-dark-text-muted">Done</div>
                        </div>
                    </div>
                </div>

                <!-- Tickets List -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle overflow-hidden">
                    <div class="p-4 border-b border-dark-border-subtle">
                        <h3 class="text-lg font-semibold text-dark-text-primary">Tickets in Cycle</h3>
                    </div>

                    <div v-if="cycle.tickets.length === 0" class="p-8 text-center text-dark-text-muted">
                        No tickets assigned to this cycle yet
                    </div>

                    <div v-else class="divide-y divide-dark-border-subtle">
                        <Link
                            v-for="ticket in cycle.tickets"
                            :key="ticket.id"
                            :href="route('tickets.show', ticket.id)"
                            class="block p-4 hover:bg-dark-bg-elevated transition-colors group"
                        >
                            <div class="flex items-center gap-4">
                                <span class="text-sm font-mono text-dark-accent-cyan">{{ ticket.display_id }}</span>
                                <span
                                    :class="getTypeColor(ticket.type)"
                                    class="px-2 py-0.5 text-xs font-semibold border rounded-lg uppercase"
                                >
                                    {{ ticket.type }}
                                </span>
                                <span class="flex-1 text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors">
                                    {{ ticket.title }}
                                </span>
                                <!-- Labels -->
                                <div v-if="ticket.labels && ticket.labels.length > 0" class="flex gap-1">
                                    <span
                                        v-for="label in ticket.labels.slice(0, 2)"
                                        :key="label.id"
                                        class="px-1.5 py-0.5 text-[10px] font-medium rounded-full"
                                        :style="{ backgroundColor: label.color + '20', color: label.color }"
                                    >
                                        {{ label.name }}
                                    </span>
                                </div>
                                <span
                                    :class="getStatusColor(ticket.status)"
                                    class="px-2 py-1 text-xs font-semibold rounded-lg"
                                >
                                    {{ formatStatus(ticket.status) }}
                                </span>
                                <span v-if="ticket.assignee" class="text-sm text-dark-text-muted">
                                    {{ ticket.assignee.name }}
                                </span>
                                <span v-else class="text-sm text-dark-text-muted italic">
                                    Unassigned
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
