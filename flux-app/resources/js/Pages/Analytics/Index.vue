<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Project {
    id: number;
    name: string;
    key: string;
}

interface StatusData {
    status: string;
    count: number;
    color: string;
}

interface TypeData {
    type: string;
    count: number;
    color: string;
}

interface PriorityData {
    priority: string;
    count: number;
    color: string;
}

interface VelocityPoint {
    week: string;
    completed: number;
}

interface TrendPoint {
    date: string;
    created: number;
    completed: number;
}

interface TimePoint {
    date: string;
    hours: number;
}

interface TimeConsumer {
    id: number;
    title: string;
    display_id: string;
    minutes: number;
    formatted: string;
}

interface WorkloadItem {
    user_id: number | null;
    name: string;
    count: number;
    in_progress: number;
    to_do: number;
}

interface CycleProgress {
    id: number;
    name: string;
    status: string;
    total: number;
    completed: number;
    percentage: number;
}

interface LabelUsage {
    id: number;
    name: string;
    color: string;
    count: number;
}

const props = defineProps<{
    projects: Project[];
    selectedProjectId: number | null;
    dateRange: string;
    ticketStats: {
        total: number;
        open: number;
        completed: number;
        overdue: number;
    };
    ticketsByStatus: StatusData[];
    ticketsByType: TypeData[];
    ticketsByPriority: PriorityData[];
    velocityData: VelocityPoint[];
    avgVelocity: number;
    creationTrend: TrendPoint[];
    timeStats: {
        total_minutes: number;
        formatted_total: string;
        avg_per_day: string;
    };
    timeByDay: TimePoint[];
    topTimeConsumers: TimeConsumer[];
    workloadData: WorkloadItem[];
    cycleProgress: CycleProgress[];
    labelsUsage: LabelUsage[];
}>();

// Filters
const selectedProject = ref<number | string>(props.selectedProjectId ?? '');
const selectedRange = ref(props.dateRange);

const applyFilters = () => {
    router.get(route('analytics.index'), {
        project_id: selectedProject.value || undefined,
        range: selectedRange.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Chart dimensions
const chartWidth = 700;
const chartHeight = 200;
const barChartHeight = 180;
const padding = { top: 20, right: 20, bottom: 40, left: 50 };
const innerWidth = chartWidth - padding.left - padding.right;
const innerHeight = chartHeight - padding.top - padding.bottom;
const barInnerHeight = barChartHeight - padding.top - padding.bottom;

// Velocity chart scales
const velocityMax = computed(() => Math.max(...props.velocityData.map(d => d.completed), 5));

const velocityXScale = (index: number) => {
    const total = props.velocityData.length - 1;
    return padding.left + (index / Math.max(total, 1)) * innerWidth;
};

const velocityYScale = (value: number) => {
    return padding.top + innerHeight - (value / velocityMax.value) * innerHeight;
};

const velocityLinePath = computed(() => {
    if (props.velocityData.length === 0) return '';
    return props.velocityData.map((point, index) => {
        const x = velocityXScale(index);
        const y = velocityYScale(point.completed);
        return `${index === 0 ? 'M' : 'L'} ${x} ${y}`;
    }).join(' ');
});

const velocityAreaPath = computed(() => {
    if (props.velocityData.length === 0) return '';
    const linePath = props.velocityData.map((point, index) => {
        const x = velocityXScale(index);
        const y = velocityYScale(point.completed);
        return `${index === 0 ? 'M' : 'L'} ${x} ${y}`;
    }).join(' ');

    const lastX = velocityXScale(props.velocityData.length - 1);
    const firstX = velocityXScale(0);
    const bottomY = padding.top + innerHeight;

    return `${linePath} L ${lastX} ${bottomY} L ${firstX} ${bottomY} Z`;
});

// Y-axis ticks for velocity
const velocityYTicks = computed(() => {
    const ticks = [];
    const tickCount = 4;
    for (let i = 0; i <= tickCount; i++) {
        const value = (velocityMax.value / tickCount) * i;
        ticks.push({
            value: Math.round(value),
            y: velocityYScale(value),
        });
    }
    return ticks;
});

// Time chart scales
const timeMax = computed(() => Math.max(...props.timeByDay.map(d => d.hours), 1));

const timeXScale = (index: number) => {
    const total = props.timeByDay.length - 1;
    return padding.left + (index / Math.max(total, 1)) * innerWidth;
};

const timeYScale = (value: number) => {
    return padding.top + barInnerHeight - (value / timeMax.value) * barInnerHeight;
};

// Donut chart calculations
const donutRadius = 70;
const donutInnerRadius = 45;
const donutCenter = { x: 90, y: 90 };

const statusDonutSegments = computed(() => {
    const total = props.ticketsByStatus.reduce((sum, d) => sum + d.count, 0);
    if (total === 0) return [];

    let currentAngle = -90; // Start from top
    return props.ticketsByStatus.filter(d => d.count > 0).map(segment => {
        const angle = (segment.count / total) * 360;
        const startAngle = currentAngle;
        const endAngle = currentAngle + angle;
        currentAngle = endAngle;

        const startRad = (startAngle * Math.PI) / 180;
        const endRad = (endAngle * Math.PI) / 180;

        const x1 = donutCenter.x + donutRadius * Math.cos(startRad);
        const y1 = donutCenter.y + donutRadius * Math.sin(startRad);
        const x2 = donutCenter.x + donutRadius * Math.cos(endRad);
        const y2 = donutCenter.y + donutRadius * Math.sin(endRad);

        const x3 = donutCenter.x + donutInnerRadius * Math.cos(endRad);
        const y3 = donutCenter.y + donutInnerRadius * Math.sin(endRad);
        const x4 = donutCenter.x + donutInnerRadius * Math.cos(startRad);
        const y4 = donutCenter.y + donutInnerRadius * Math.sin(startRad);

        const largeArc = angle > 180 ? 1 : 0;

        const path = `M ${x1} ${y1} A ${donutRadius} ${donutRadius} 0 ${largeArc} 1 ${x2} ${y2} L ${x3} ${y3} A ${donutInnerRadius} ${donutInnerRadius} 0 ${largeArc} 0 ${x4} ${y4} Z`;

        return {
            ...segment,
            path,
            percentage: Math.round((segment.count / total) * 100),
        };
    });
});

// Bar chart for types/priorities
const typeBarWidth = computed(() => {
    const count = props.ticketsByType.filter(d => d.count > 0).length;
    return count > 0 ? Math.min(60, (innerWidth - 40) / count) : 60;
});

const typeMax = computed(() => Math.max(...props.ticketsByType.map(d => d.count), 1));

// Workload bar calculations
const workloadMax = computed(() => Math.max(...props.workloadData.map(d => d.count), 1));
</script>

<template>
    <Head title="Analytics" />

    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <div class="absolute inset-0 bg-dark-accent-cyan/20 blur-xl rounded-full"></div>
                        <div class="relative w-2 h-2 bg-dark-accent-cyan rounded-full animate-pulse"></div>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                            Analytics
                        </h2>
                        <p class="text-sm text-dark-text-muted">Insights and metrics across your projects</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex items-center gap-3">
                    <select
                        v-model="selectedProject"
                        @change="applyFilters"
                        class="bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-primary text-sm rounded-lg px-3 py-2 focus:ring-dark-accent-cyan focus:border-dark-accent-cyan"
                    >
                        <option value="">All Projects</option>
                        <option v-for="project in projects" :key="project.id" :value="project.id">
                            {{ project.name }}
                        </option>
                    </select>
                    <select
                        v-model="selectedRange"
                        @change="applyFilters"
                        class="bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-primary text-sm rounded-lg px-3 py-2 focus:ring-dark-accent-cyan focus:border-dark-accent-cyan"
                    >
                        <option value="7">Last 7 days</option>
                        <option value="14">Last 14 days</option>
                        <option value="30">Last 30 days</option>
                        <option value="90">Last 90 days</option>
                        <option value="all">All time</option>
                    </select>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                <!-- Stats Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-cyan/30 p-5 transition-all">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <p class="text-dark-text-muted text-sm mb-1">Total Tickets</p>
                            <p class="text-3xl font-bold text-dark-text-primary">{{ ticketStats.total }}</p>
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
                            <p class="text-dark-text-muted text-sm mb-1">Open</p>
                            <p class="text-3xl font-bold text-dark-text-primary">{{ ticketStats.open }}</p>
                        </div>
                        <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-accent-magenta/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-status-success/30 p-5 transition-all">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-status-success/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <p class="text-dark-text-muted text-sm mb-1">Completed</p>
                            <p class="text-3xl font-bold text-dark-status-success">{{ ticketStats.completed }}</p>
                        </div>
                        <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-status-success/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-dark-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="group relative overflow-hidden rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-status-danger/30 p-5 transition-all">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-status-danger/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <p class="text-dark-text-muted text-sm mb-1">Overdue</p>
                            <p class="text-3xl font-bold" :class="ticketStats.overdue > 0 ? 'text-dark-status-danger' : 'text-dark-text-primary'">{{ ticketStats.overdue }}</p>
                        </div>
                        <div class="absolute top-4 right-4 w-10 h-10 rounded-lg bg-dark-status-danger/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-dark-status-danger" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1: Velocity & Status Distribution -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Velocity Chart -->
                    <div class="lg:col-span-2 bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-dark-text-primary flex items-center gap-2">
                                    <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                    Velocity
                                </h3>
                                <p class="text-sm text-dark-text-muted">Tickets completed per week</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-dark-accent-cyan">{{ avgVelocity }}</p>
                                <p class="text-xs text-dark-text-muted">avg/week</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <svg :width="chartWidth" :height="chartHeight" class="w-full" :viewBox="`0 0 ${chartWidth} ${chartHeight}`" preserveAspectRatio="xMidYMid meet">
                                <!-- Grid lines -->
                                <g class="grid">
                                    <line
                                        v-for="tick in velocityYTicks"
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

                                <!-- Y-axis labels -->
                                <g class="y-axis">
                                    <text
                                        v-for="tick in velocityYTicks"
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

                                <!-- X-axis labels -->
                                <g class="x-axis">
                                    <text
                                        v-for="(point, index) in velocityData"
                                        :key="point.week"
                                        :x="velocityXScale(index)"
                                        :y="chartHeight - 10"
                                        text-anchor="middle"
                                        class="text-[10px] fill-dark-text-muted"
                                    >
                                        {{ point.week }}
                                    </text>
                                </g>

                                <!-- Area fill -->
                                <path
                                    v-if="velocityAreaPath"
                                    :d="velocityAreaPath"
                                    fill="url(#velocityGradient)"
                                    opacity="0.3"
                                />

                                <!-- Line -->
                                <path
                                    v-if="velocityLinePath"
                                    :d="velocityLinePath"
                                    fill="none"
                                    stroke="currentColor"
                                    class="text-dark-accent-cyan"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                                <!-- Data points -->
                                <circle
                                    v-for="(point, index) in velocityData"
                                    :key="index"
                                    :cx="velocityXScale(index)"
                                    :cy="velocityYScale(point.completed)"
                                    r="4"
                                    fill="currentColor"
                                    class="text-dark-accent-cyan"
                                />

                                <!-- Gradient definition -->
                                <defs>
                                    <linearGradient id="velocityGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="#06b6d4" stop-opacity="0.5" />
                                        <stop offset="100%" stop-color="#06b6d4" stop-opacity="0" />
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>
                    </div>

                    <!-- Status Distribution Donut -->
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                        <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                            </svg>
                            By Status
                        </h3>

                        <div class="flex items-center justify-center">
                            <svg width="180" height="180" viewBox="0 0 180 180">
                                <path
                                    v-for="segment in statusDonutSegments"
                                    :key="segment.status"
                                    :d="segment.path"
                                    :fill="segment.color"
                                    class="transition-opacity hover:opacity-80 cursor-pointer"
                                />
                                <!-- Center text -->
                                <text x="90" y="85" text-anchor="middle" class="text-2xl font-bold fill-dark-text-primary">
                                    {{ ticketStats.total }}
                                </text>
                                <text x="90" y="105" text-anchor="middle" class="text-xs fill-dark-text-muted">
                                    total
                                </text>
                            </svg>
                        </div>

                        <!-- Legend -->
                        <div class="mt-4 space-y-2">
                            <div
                                v-for="segment in statusDonutSegments"
                                :key="segment.status"
                                class="flex items-center justify-between text-sm"
                            >
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-sm" :style="{ backgroundColor: segment.color }"></div>
                                    <span class="text-dark-text-secondary">{{ segment.status }}</span>
                                </div>
                                <span class="text-dark-text-primary font-medium">{{ segment.count }} ({{ segment.percentage }}%)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2: Time Tracking & Type/Priority -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Time Tracking Chart -->
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-dark-text-primary flex items-center gap-2">
                                    <svg class="w-5 h-5 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Time Logged
                                </h3>
                                <p class="text-sm text-dark-text-muted">Hours tracked per day</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-dark-accent-yellow">{{ timeStats.formatted_total }}</p>
                                <p class="text-xs text-dark-text-muted">{{ timeStats.avg_per_day }}/day avg</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <svg :width="chartWidth" :height="barChartHeight" class="w-full" :viewBox="`0 0 ${chartWidth} ${barChartHeight}`" preserveAspectRatio="xMidYMid meet">
                                <!-- Bars -->
                                <g class="bars">
                                    <rect
                                        v-for="(point, index) in timeByDay"
                                        :key="point.date"
                                        :x="timeXScale(index) - 12"
                                        :y="timeYScale(point.hours)"
                                        width="24"
                                        :height="barInnerHeight - (timeYScale(point.hours) - padding.top)"
                                        fill="currentColor"
                                        class="text-dark-accent-yellow/70 hover:text-dark-accent-yellow transition-colors"
                                        rx="4"
                                    />
                                </g>

                                <!-- X-axis labels -->
                                <g class="x-axis">
                                    <text
                                        v-for="(point, index) in timeByDay"
                                        :key="point.date"
                                        :x="timeXScale(index)"
                                        :y="barChartHeight - 10"
                                        text-anchor="middle"
                                        class="text-[10px] fill-dark-text-muted"
                                    >
                                        {{ point.date }}
                                    </text>
                                </g>
                            </svg>
                        </div>

                        <!-- Top Time Consumers -->
                        <div v-if="topTimeConsumers.length > 0" class="mt-6 border-t border-dark-border-subtle pt-4">
                            <h4 class="text-sm font-medium text-dark-text-secondary mb-3">Top Time Consumers</h4>
                            <div class="space-y-2">
                                <div
                                    v-for="ticket in topTimeConsumers"
                                    :key="ticket.id"
                                    class="flex items-center justify-between text-sm"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-dark-accent-cyan font-mono text-xs">{{ ticket.display_id }}</span>
                                        <span class="text-dark-text-secondary truncate">{{ ticket.title }}</span>
                                    </div>
                                    <span class="text-dark-accent-yellow font-medium ml-2 whitespace-nowrap">{{ ticket.formatted }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Type & Priority Distribution -->
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                        <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-dark-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            Distribution
                        </h3>

                        <!-- By Type -->
                        <div class="mb-6">
                            <h4 class="text-sm font-medium text-dark-text-secondary mb-3">By Type</h4>
                            <div class="space-y-3">
                                <div v-for="item in ticketsByType" :key="item.type" class="flex items-center gap-3">
                                    <div class="w-16 text-sm text-dark-text-secondary">{{ item.type }}</div>
                                    <div class="flex-1 bg-dark-bg-elevated rounded-full h-6 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-500 flex items-center justify-end pr-2"
                                            :style="{
                                                width: `${typeMax > 0 ? (item.count / typeMax) * 100 : 0}%`,
                                                backgroundColor: item.color + '60',
                                                minWidth: item.count > 0 ? '30px' : '0'
                                            }"
                                        >
                                            <span class="text-xs font-medium text-dark-text-primary">{{ item.count }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- By Priority -->
                        <div>
                            <h4 class="text-sm font-medium text-dark-text-secondary mb-3">By Priority</h4>
                            <div class="space-y-3">
                                <div v-for="item in ticketsByPriority" :key="item.priority" class="flex items-center gap-3">
                                    <div class="w-16 text-sm text-dark-text-secondary">{{ item.priority }}</div>
                                    <div class="flex-1 bg-dark-bg-elevated rounded-full h-6 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-500 flex items-center justify-end pr-2"
                                            :style="{
                                                width: `${typeMax > 0 ? (item.count / typeMax) * 100 : 0}%`,
                                                backgroundColor: item.color + '60',
                                                minWidth: item.count > 0 ? '30px' : '0'
                                            }"
                                        >
                                            <span class="text-xs font-medium text-dark-text-primary">{{ item.count }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 3: Team Workload & Cycles/Labels -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Team Workload -->
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                        <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Team Workload
                        </h3>

                        <div v-if="workloadData.length === 0" class="text-center py-8 text-dark-text-muted">
                            No assigned tickets
                        </div>

                        <div v-else class="space-y-4">
                            <div
                                v-for="member in workloadData"
                                :key="member.user_id ?? 'unassigned'"
                                class="group"
                            >
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-sm font-bold text-dark-accent-cyan">
                                            {{ member.name.charAt(0) }}
                                        </div>
                                        <span class="text-dark-text-primary font-medium">{{ member.name }}</span>
                                    </div>
                                    <span class="text-dark-text-secondary text-sm">{{ member.count }} tickets</span>
                                </div>
                                <div class="flex h-4 rounded-full overflow-hidden bg-dark-bg-elevated">
                                    <div
                                        class="bg-dark-accent-cyan/70 transition-all"
                                        :style="{ width: `${(member.in_progress / workloadMax) * 100}%` }"
                                        :title="`In Progress: ${member.in_progress}`"
                                    ></div>
                                    <div
                                        class="bg-dark-text-muted/50 transition-all"
                                        :style="{ width: `${(member.to_do / workloadMax) * 100}%` }"
                                        :title="`To Do: ${member.to_do}`"
                                    ></div>
                                </div>
                                <div class="flex gap-4 mt-1 text-xs text-dark-text-muted">
                                    <span class="flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full bg-dark-accent-cyan/70"></span>
                                        In Progress: {{ member.in_progress }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full bg-dark-text-muted/50"></span>
                                        To Do: {{ member.to_do }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cycles & Labels -->
                    <div class="space-y-6">
                        <!-- Cycle Progress -->
                        <div v-if="cycleProgress.length > 0" class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                            <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Recent Cycles
                            </h3>

                            <div class="space-y-4">
                                <div v-for="cycle in cycleProgress" :key="cycle.id">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-dark-text-primary font-medium">{{ cycle.name }}</span>
                                            <span
                                                :class="[
                                                    'px-2 py-0.5 text-xs font-semibold rounded-lg uppercase',
                                                    cycle.status === 'active' ? 'bg-dark-accent-cyan text-dark-bg' :
                                                    cycle.status === 'completed' ? 'bg-dark-status-success text-white' :
                                                    'bg-dark-bg-elevated text-dark-text-secondary'
                                                ]"
                                            >
                                                {{ cycle.status }}
                                            </span>
                                        </div>
                                        <span class="text-dark-text-secondary text-sm">{{ cycle.completed }}/{{ cycle.total }}</span>
                                    </div>
                                    <div class="h-2 bg-dark-bg-elevated rounded-full overflow-hidden">
                                        <div
                                            class="h-full bg-gradient-to-r from-dark-accent-magenta to-dark-accent-cyan rounded-full transition-all duration-500"
                                            :style="{ width: `${cycle.percentage}%` }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Labels Usage -->
                        <div v-if="labelsUsage.length > 0" class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                            <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                Popular Labels
                            </h3>

                            <div class="flex flex-wrap gap-2">
                                <div
                                    v-for="label in labelsUsage"
                                    :key="label.id"
                                    class="flex items-center gap-2 px-3 py-1.5 rounded-full text-sm"
                                    :style="{ backgroundColor: label.color + '20', color: label.color }"
                                >
                                    <span class="font-medium">{{ label.name }}</span>
                                    <span class="opacity-70">{{ label.count }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Empty state for cycles -->
                        <div v-if="cycleProgress.length === 0 && selectedProjectId" class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6 text-center">
                            <svg class="w-12 h-12 mx-auto mb-3 text-dark-text-muted opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <p class="text-dark-text-muted">No cycles found for this project</p>
                        </div>
                    </div>
                </div>

                <!-- Creation Trend -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle p-6">
                    <h3 class="text-lg font-semibold text-dark-text-primary mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-dark-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                        </svg>
                        Created vs Completed Trend
                    </h3>

                    <!-- Legend -->
                    <div class="flex items-center gap-6 mb-4">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-0.5 bg-dark-accent-magenta"></div>
                            <span class="text-sm text-dark-text-muted">Created</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-0.5 bg-dark-status-success"></div>
                            <span class="text-sm text-dark-text-muted">Completed</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <svg :width="chartWidth + 100" :height="chartHeight" class="w-full" :viewBox="`0 0 ${chartWidth + 100} ${chartHeight}`" preserveAspectRatio="xMidYMid meet">
                            <!-- Bars -->
                            <g class="bars">
                                <g v-for="(point, index) in creationTrend" :key="point.date">
                                    <!-- Created bar -->
                                    <rect
                                        :x="padding.left + (index / creationTrend.length) * (innerWidth + 60) + 2"
                                        :y="velocityYScale(point.created)"
                                        width="8"
                                        :height="innerHeight - (velocityYScale(point.created) - padding.top)"
                                        fill="currentColor"
                                        class="text-dark-accent-magenta/70"
                                        rx="2"
                                    />
                                    <!-- Completed bar -->
                                    <rect
                                        :x="padding.left + (index / creationTrend.length) * (innerWidth + 60) + 12"
                                        :y="velocityYScale(point.completed)"
                                        width="8"
                                        :height="innerHeight - (velocityYScale(point.completed) - padding.top)"
                                        fill="currentColor"
                                        class="text-dark-status-success/70"
                                        rx="2"
                                    />
                                </g>
                            </g>

                            <!-- X-axis labels (every 5th) -->
                            <g class="x-axis">
                                <text
                                    v-for="(point, index) in creationTrend.filter((_, i) => i % 5 === 0)"
                                    :key="point.date"
                                    :x="padding.left + (creationTrend.indexOf(point) / creationTrend.length) * (innerWidth + 60) + 10"
                                    :y="chartHeight - 10"
                                    text-anchor="middle"
                                    class="text-[10px] fill-dark-text-muted"
                                >
                                    {{ point.date }}
                                </text>
                            </g>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
