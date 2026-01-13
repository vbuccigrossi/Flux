<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import draggable from 'vuedraggable';
import axios from 'axios';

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

interface Label {
    id: number;
    name: string;
    color: string;
    description: string | null;
    project_id: number;
}

interface SavedView {
    id: number;
    name: string;
    filters: Record<string, any>;
    is_default: boolean;
    project_id: number | null;
}

interface Ticket {
    id: number;
    title: string;
    description: string;
    type: 'epic' | 'story' | 'task' | 'bug';
    status: string;
    priority: 'low' | 'medium' | 'high' | 'urgent';
    display_id: string;
    project: Project;
    assignee: User | null;
    reporter: User;
    created_at: string;
    due_date: string | null;
    estimate: number | null;
    parent_id: number | null;
    labels: Label[];
}

const props = defineProps<{
    tickets: {
        data: Ticket[];
        links: any;
        meta: any;
    };
    projects: Project[];
    users: User[];
    availableLabels: Label[];
    savedViews: SavedView[];
    filters: {
        project_id?: number;
        type?: string;
        status?: string;
        priority?: string;
        assignee_id?: number;
        search?: string;
        labels?: string;
    };
}>();

const filters = ref({
    project_id: props.filters.project_id || '',
    type: props.filters.type || '',
    status: props.filters.status || '',
    priority: props.filters.priority || '',
    search: props.filters.search || '',
    labels: props.filters.labels || '',
});

// Label filter state
const selectedLabelIds = ref<number[]>(
    props.filters.labels ? props.filters.labels.split(',').map(Number).filter(Boolean) : []
);
const showLabelFilter = ref(false);

const toggleLabelFilter = (labelId: number) => {
    const index = selectedLabelIds.value.indexOf(labelId);
    if (index === -1) {
        selectedLabelIds.value.push(labelId);
    } else {
        selectedLabelIds.value.splice(index, 1);
    }
    filters.value.labels = selectedLabelIds.value.join(',');
};

const isLabelFilterSelected = (labelId: number) => {
    return selectedLabelIds.value.includes(labelId);
};

// Saved views state
const savedViewsList = ref<SavedView[]>(props.savedViews || []);
const showSaveViewModal = ref(false);
const newViewName = ref('');
const savingView = ref(false);
const activeViewId = ref<number | null>(null);

const hasActiveFilters = computed(() => {
    return filters.value.project_id || filters.value.type || filters.value.status ||
           filters.value.priority || filters.value.search || filters.value.labels;
});

const loadSavedView = (view: SavedView) => {
    activeViewId.value = view.id;
    filters.value = {
        project_id: view.filters.project_id || '',
        type: view.filters.type || '',
        status: view.filters.status || '',
        priority: view.filters.priority || '',
        search: view.filters.search || '',
        labels: view.filters.labels || '',
    };
    selectedLabelIds.value = view.filters.labels
        ? view.filters.labels.split(',').map(Number).filter(Boolean)
        : [];
    applyFilters();
};

const saveCurrentView = async () => {
    if (!newViewName.value.trim()) return;

    savingView.value = true;
    try {
        const response = await axios.post(route('saved-views.store'), {
            name: newViewName.value.trim(),
            project_id: filters.value.project_id || null,
            filters: {
                project_id: filters.value.project_id || null,
                type: filters.value.type || null,
                status: filters.value.status || null,
                priority: filters.value.priority || null,
                search: filters.value.search || null,
                labels: filters.value.labels || null,
            },
        });
        savedViewsList.value.push(response.data.view);
        newViewName.value = '';
        showSaveViewModal.value = false;
        activeViewId.value = response.data.view.id;
    } catch (error) {
        console.error('Failed to save view:', error);
    } finally {
        savingView.value = false;
    }
};

const deleteSavedView = async (viewId: number) => {
    try {
        await axios.delete(route('saved-views.destroy', viewId));
        savedViewsList.value = savedViewsList.value.filter(v => v.id !== viewId);
        if (activeViewId.value === viewId) {
            activeViewId.value = null;
        }
    } catch (error) {
        console.error('Failed to delete view:', error);
    }
};

// View mode: 'list' or 'board'
const viewMode = ref<'list' | 'board'>('list');

// Bulk selection
const selectedTickets = ref<number[]>([]);
const showBulkActions = ref(false);

const toggleTicketSelection = (ticketId: number) => {
    const index = selectedTickets.value.indexOf(ticketId);
    if (index === -1) {
        selectedTickets.value.push(ticketId);
    } else {
        selectedTickets.value.splice(index, 1);
    }
    showBulkActions.value = selectedTickets.value.length > 0;
};

const selectAllTickets = () => {
    if (selectedTickets.value.length === props.tickets.data.length) {
        selectedTickets.value = [];
    } else {
        selectedTickets.value = props.tickets.data.map(t => t.id);
    }
    showBulkActions.value = selectedTickets.value.length > 0;
};

const clearSelection = () => {
    selectedTickets.value = [];
    showBulkActions.value = false;
};

const bulkAction = (action: string, value: string | null = null) => {
    if (selectedTickets.value.length === 0) return;

    router.post(route('tickets.bulkUpdate'), {
        ticket_ids: selectedTickets.value,
        action: action,
        value: value,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            clearSelection();
        },
    });
};

// Status columns for board view
const statusColumns = [
    { key: 'to_do', label: 'To Do' },
    { key: 'in_progress', label: 'In Progress' },
    { key: 'in_review', label: 'In Review' },
    { key: 'done', label: 'Done' },
    { key: 'blocked', label: 'Blocked' },
];

// Reactive ticket lists for each column (for drag and drop)
const ticketsByStatus = ref<Record<string, Ticket[]>>({});

// Initialize ticket lists when component mounts or tickets change
const initializeTicketLists = () => {
    const grouped: Record<string, Ticket[]> = {};
    statusColumns.forEach(col => {
        grouped[col.key] = [];
    });

    props.tickets.data.forEach(ticket => {
        if (grouped[ticket.status]) {
            grouped[ticket.status].push({ ...ticket });
        } else {
            grouped['to_do'].push({ ...ticket });
        }
    });

    ticketsByStatus.value = grouped;
};

// Initialize on mount
initializeTicketLists();

// Track when drag ended to prevent click after drop
let lastDragEndTime = 0;

const onDragStart = () => {
    lastDragEndTime = 0; // Reset on new drag
};

const onDragEnd = () => {
    lastDragEndTime = Date.now();
};

// Handle drag change - update ticket status when moved between columns
const onDragChange = (evt: any, newStatus: string) => {
    if (evt.added) {
        const ticket = evt.added.element;
        // Update the ticket status via API
        // Include _preserve flag to tell backend to redirect back instead of to ticket show
        router.put(route('tickets.update', ticket.id), {
            title: ticket.title,
            description: ticket.description,
            type: ticket.type,
            status: newStatus,
            priority: ticket.priority,
            assignee_id: ticket.assignee_id,
            parent_id: ticket.parent_id,
            estimate: ticket.estimate,
            due_date: ticket.due_date,
            _preserve: true,
        }, {
            preserveScroll: true,
            preserveState: true,
        });
    }
};

// Navigate to ticket only if not recently dragged
const navigateToTicket = (e: Event, ticketId: number) => {
    const timeSinceDragEnd = Date.now() - lastDragEndTime;
    // If drag ended less than 500ms ago, block the click
    if (lastDragEndTime > 0 && timeSinceDragEnd < 500) {
        e.preventDefault();
        e.stopPropagation();
        return;
    }
    // Use Inertia router for SPA navigation
    e.preventDefault();
    router.visit(route('tickets.show', ticketId));
};

const applyFilters = () => {
    router.get(route('tickets.index'), filters.value, {
        preserveState: true,
        replace: true,
    });
};

const clearFilters = () => {
    filters.value = {
        project_id: '',
        type: '',
        status: '',
        priority: '',
        search: '',
        labels: '',
    };
    selectedLabelIds.value = [];
    applyFilters();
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

const getTypeIcon = (type: string) => {
    switch (type) {
        case 'epic':
            return '⚡';
        case 'story':
            return '📖';
        case 'task':
            return '✓';
        case 'bug':
            return '🐛';
        default:
            return '•';
    }
};

const getPriorityColor = (priority: string) => {
    switch (priority) {
        case 'urgent':
            return 'bg-dark-status-danger/10 text-dark-status-danger border border-dark-status-danger/30';
        case 'high':
            return 'bg-dark-accent-magenta/10 text-dark-accent-magenta border border-dark-accent-magenta/30';
        case 'medium':
            return 'bg-dark-accent-yellow/10 text-dark-accent-yellow border border-dark-accent-yellow/30';
        case 'low':
            return 'bg-dark-text-secondary/10 text-dark-text-secondary border border-dark-text-secondary/30';
        default:
            return 'bg-dark-bg-elevated text-dark-text-secondary border border-dark-border-subtle';
    }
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

const getColumnIndicatorClass = (status: string) => {
    switch (status) {
        case 'to_do':
            return 'bg-dark-text-secondary';
        case 'in_progress':
            return 'bg-dark-accent-cyan';
        case 'in_review':
            return 'bg-dark-accent-magenta';
        case 'done':
            return 'bg-dark-status-success';
        case 'blocked':
            return 'bg-dark-status-danger';
        default:
            return 'bg-dark-text-secondary';
    }
};

const getColumnBorderClass = (status: string) => {
    switch (status) {
        case 'to_do':
            return 'border-dark-text-secondary/20';
        case 'in_progress':
            return 'border-dark-accent-cyan/20';
        case 'in_review':
            return 'border-dark-accent-magenta/20';
        case 'done':
            return 'border-dark-status-success/20';
        case 'blocked':
            return 'border-dark-status-danger/20';
        default:
            return 'border-dark-border-subtle';
    }
};

const formatStatus = (status: string) => {
    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
};

// Due date helper functions
const getDueDateStatus = (dueDate: string | null): 'overdue' | 'due-today' | 'due-soon' | 'normal' | null => {
    if (!dueDate) return null;

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const due = new Date(dueDate);
    due.setHours(0, 0, 0, 0);

    const diffTime = due.getTime() - today.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays < 0) return 'overdue';
    if (diffDays === 0) return 'due-today';
    if (diffDays <= 3) return 'due-soon';
    return 'normal';
};

const getDueDateColor = (dueDate: string | null) => {
    const status = getDueDateStatus(dueDate);
    switch (status) {
        case 'overdue':
            return 'text-dark-status-danger bg-dark-status-danger/10 border-dark-status-danger/30';
        case 'due-today':
            return 'text-dark-status-warning bg-dark-status-warning/10 border-dark-status-warning/30';
        case 'due-soon':
            return 'text-dark-accent-yellow bg-dark-accent-yellow/10 border-dark-accent-yellow/30';
        default:
            return 'text-dark-text-muted bg-dark-bg-elevated border-dark-border-subtle';
    }
};

const formatDueDate = (dueDate: string | null) => {
    if (!dueDate) return null;

    const status = getDueDateStatus(dueDate);
    const due = new Date(dueDate);

    if (status === 'overdue') {
        const today = new Date();
        const diffDays = Math.floor((today.getTime() - due.getTime()) / (1000 * 60 * 60 * 24));
        return diffDays === 1 ? '1 day overdue' : `${diffDays} days overdue`;
    }
    if (status === 'due-today') {
        return 'Due today';
    }
    if (status === 'due-soon') {
        const today = new Date();
        const diffDays = Math.ceil((due.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
        return diffDays === 1 ? 'Due tomorrow' : `Due in ${diffDays} days`;
    }

    return due.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};
</script>

<template>
    <Head title="Tickets" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="absolute inset-0 bg-dark-accent-cyan/20 blur-xl rounded-full"></div>
                    <div class="relative w-2 h-2 bg-dark-accent-cyan rounded-full animate-pulse"></div>
                </div>
                <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                    Tickets
                </h2>
            </div>
        </template>

        <template #header-actions>
            <!-- View Toggle -->
            <div class="flex items-center bg-dark-bg-elevated/50 rounded-lg border border-dark-border-subtle p-1">
                <button
                    @click="viewMode = 'list'"
                    :class="[
                        'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-sm font-medium transition-all',
                        viewMode === 'list'
                            ? 'bg-dark-accent-cyan text-dark-bg'
                            : 'text-dark-text-secondary hover:text-dark-text-primary'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    List
                </button>
                <button
                    @click="viewMode = 'board'; initializeTicketLists()"
                    :class="[
                        'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-sm font-medium transition-all',
                        viewMode === 'board'
                            ? 'bg-dark-accent-cyan text-dark-bg'
                            : 'text-dark-text-secondary hover:text-dark-text-primary'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                    </svg>
                    Board
                </button>
            </div>

            <Link
                :href="route('tickets.create')"
                class="flex items-center gap-2 px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Ticket
            </Link>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-[1800px] sm:px-6 lg:px-8">
                <!-- Saved Views Bar -->
                <div v-if="savedViewsList.length > 0 || hasActiveFilters" class="mb-4 flex items-center gap-3 flex-wrap">
                    <!-- Saved Views Pills -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm text-dark-text-muted">Views:</span>
                        <button
                            v-for="view in savedViewsList"
                            :key="view.id"
                            @click="loadSavedView(view)"
                            :class="[
                                'group flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-lg transition-all',
                                activeViewId === view.id
                                    ? 'bg-dark-accent-cyan text-dark-bg'
                                    : 'bg-dark-bg-surface border border-dark-border-subtle text-dark-text-secondary hover:border-dark-accent-cyan/50 hover:text-dark-text-primary'
                            ]"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            {{ view.name }}
                            <span v-if="view.is_default" class="px-1 py-0.5 text-[10px] uppercase bg-dark-accent-yellow/20 text-dark-accent-yellow rounded">Default</span>
                            <button
                                @click.stop="deleteSavedView(view.id)"
                                class="opacity-0 group-hover:opacity-100 ml-1 p-0.5 rounded hover:bg-dark-status-danger/20 hover:text-dark-status-danger transition-all"
                                title="Delete view"
                            >
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </button>
                    </div>

                    <!-- Save Current View Button -->
                    <button
                        v-if="hasActiveFilters"
                        @click="showSaveViewModal = true"
                        class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium bg-dark-bg-elevated border border-dashed border-dark-border-subtle text-dark-text-muted rounded-lg hover:border-dark-accent-cyan/50 hover:text-dark-accent-cyan transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Save View
                    </button>

                    <!-- Clear Active View -->
                    <button
                        v-if="activeViewId"
                        @click="activeViewId = null; clearFilters()"
                        class="text-sm text-dark-text-muted hover:text-dark-text-secondary transition-colors"
                    >
                        Clear view
                    </button>
                </div>

                <!-- Filters -->
                <div class="mb-6 bg-dark-bg-surface p-4 rounded-xl border border-dark-border-subtle">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
                        <!-- Search -->
                        <div>
                            <input
                                v-model="filters.search"
                                type="text"
                                placeholder="Search tickets..."
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan transition-colors"
                                @keyup.enter="applyFilters"
                            />
                        </div>

                        <!-- Project Filter -->
                        <div>
                            <select
                                v-model="filters.project_id"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan transition-colors"
                            >
                                <option value="">All Projects</option>
                                <option v-for="project in projects" :key="project.id" :value="project.id">
                                    {{ project.key }} - {{ project.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Type Filter -->
                        <div>
                            <select
                                v-model="filters.type"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan transition-colors"
                            >
                                <option value="">All Types</option>
                                <option value="epic">Epic</option>
                                <option value="story">Story</option>
                                <option value="task">Task</option>
                                <option value="bug">Bug</option>
                            </select>
                        </div>

                        <!-- Status Filter (hidden in board view) -->
                        <div v-if="viewMode === 'list'">
                            <select
                                v-model="filters.status"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan transition-colors"
                            >
                                <option value="">All Statuses</option>
                                <option value="to_do">To Do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="in_review">In Review</option>
                                <option value="done">Done</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>

                        <!-- Priority Filter -->
                        <div>
                            <select
                                v-model="filters.priority"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan transition-colors"
                            >
                                <option value="">All Priorities</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <!-- Labels Filter Row -->
                    <div v-if="availableLabels.length > 0" class="flex items-center gap-3 mb-4">
                        <span class="text-sm text-dark-text-muted">Labels:</span>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="label in availableLabels"
                                :key="label.id"
                                @click="toggleLabelFilter(label.id)"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full transition-all',
                                    isLabelFilterSelected(label.id)
                                        ? 'ring-2 ring-offset-1 ring-offset-dark-bg-surface ring-current'
                                        : 'opacity-60 hover:opacity-100'
                                ]"
                                :style="{
                                    backgroundColor: label.color + '20',
                                    color: label.color,
                                    border: '1px solid ' + label.color + '40'
                                }"
                            >
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: label.color }"></span>
                                {{ label.name }}
                                <svg v-if="isLabelFilterSelected(label.id)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button
                            @click="applyFilters"
                            class="px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:bg-dark-accent-cyan/90 transition-colors"
                        >
                            Apply Filters
                        </button>
                        <button
                            @click="clearFilters"
                            class="px-4 py-2 bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-secondary rounded-xl hover:border-dark-text-secondary transition-colors"
                        >
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Bulk Actions Toolbar -->
                <Transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition ease-in duration-150"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-2"
                >
                    <div
                        v-if="showBulkActions && viewMode === 'list'"
                        class="mb-4 p-4 bg-dark-accent-cyan/10 border border-dark-accent-cyan/30 rounded-xl flex items-center justify-between"
                    >
                        <div class="flex items-center gap-4">
                            <span class="text-dark-accent-cyan font-medium">
                                {{ selectedTickets.length }} ticket{{ selectedTickets.length === 1 ? '' : 's' }} selected
                            </span>
                            <button
                                @click="clearSelection"
                                class="text-sm text-dark-text-muted hover:text-dark-text-primary transition-colors"
                            >
                                Clear selection
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <!-- Status dropdown -->
                            <div class="relative group">
                                <button class="px-3 py-1.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-lg text-sm text-dark-text-secondary hover:border-dark-accent-cyan/50 transition-colors">
                                    Set Status
                                </button>
                                <div class="absolute right-0 mt-1 w-40 bg-dark-bg-surface border border-dark-border-subtle rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-20">
                                    <button @click="bulkAction('status', 'to_do')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors rounded-t-lg">To Do</button>
                                    <button @click="bulkAction('status', 'in_progress')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors">In Progress</button>
                                    <button @click="bulkAction('status', 'in_review')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors">In Review</button>
                                    <button @click="bulkAction('status', 'done')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors">Done</button>
                                    <button @click="bulkAction('status', 'blocked')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors rounded-b-lg">Blocked</button>
                                </div>
                            </div>

                            <!-- Priority dropdown -->
                            <div class="relative group">
                                <button class="px-3 py-1.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-lg text-sm text-dark-text-secondary hover:border-dark-accent-cyan/50 transition-colors">
                                    Set Priority
                                </button>
                                <div class="absolute right-0 mt-1 w-32 bg-dark-bg-surface border border-dark-border-subtle rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-20">
                                    <button @click="bulkAction('priority', 'low')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors rounded-t-lg">Low</button>
                                    <button @click="bulkAction('priority', 'medium')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors">Medium</button>
                                    <button @click="bulkAction('priority', 'high')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors">High</button>
                                    <button @click="bulkAction('priority', 'urgent')" class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors rounded-b-lg">Urgent</button>
                                </div>
                            </div>

                            <!-- Assignee dropdown -->
                            <div class="relative group">
                                <button class="px-3 py-1.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-lg text-sm text-dark-text-secondary hover:border-dark-accent-cyan/50 transition-colors">
                                    Assign To
                                </button>
                                <div class="absolute right-0 mt-1 w-48 bg-dark-bg-surface border border-dark-border-subtle rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-20 max-h-64 overflow-y-auto">
                                    <button @click="bulkAction('assignee', 'unassign')" class="w-full px-3 py-2 text-left text-sm text-dark-text-muted hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors rounded-t-lg italic">Unassign</button>
                                    <button
                                        v-for="user in users"
                                        :key="user.id"
                                        @click="bulkAction('assignee', String(user.id))"
                                        class="w-full px-3 py-2 text-left text-sm text-dark-text-secondary hover:bg-dark-bg-elevated hover:text-dark-text-primary transition-colors"
                                    >
                                        {{ user.name }}
                                    </button>
                                </div>
                            </div>

                            <!-- Delete button -->
                            <button
                                @click="bulkAction('delete')"
                                class="px-3 py-1.5 bg-dark-status-danger/10 border border-dark-status-danger/30 rounded-lg text-sm text-dark-status-danger hover:bg-dark-status-danger/20 transition-colors"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </Transition>

                <!-- List View -->
                <div v-if="viewMode === 'list'" class="bg-dark-bg-surface rounded-xl border border-dark-border-subtle overflow-hidden">
                    <!-- Select All Header -->
                    <div v-if="tickets.data.length > 0" class="px-4 py-2 bg-dark-bg-elevated/50 border-b border-dark-border-subtle flex items-center gap-3">
                        <input
                            type="checkbox"
                            :checked="selectedTickets.length === tickets.data.length && tickets.data.length > 0"
                            :indeterminate="selectedTickets.length > 0 && selectedTickets.length < tickets.data.length"
                            @change="selectAllTickets"
                            class="w-4 h-4 rounded border-dark-border-subtle bg-dark-bg-elevated text-dark-accent-cyan focus:ring-dark-accent-cyan focus:ring-offset-0"
                        />
                        <span class="text-sm text-dark-text-muted">
                            {{ selectedTickets.length > 0 ? `${selectedTickets.length} selected` : 'Select all' }}
                        </span>
                    </div>

                    <div v-if="tickets.data.length === 0" class="p-8 text-center text-dark-text-muted">
                        No tickets found. Create your first ticket to get started!
                    </div>

                    <div v-else class="divide-y divide-dark-border-subtle">
                        <div
                            v-for="ticket in tickets.data"
                            :key="ticket.id"
                            class="flex items-start p-4 hover:bg-dark-bg-elevated transition-colors group"
                        >
                            <!-- Checkbox -->
                            <div class="flex items-center mr-4 pt-1">
                                <input
                                    type="checkbox"
                                    :checked="selectedTickets.includes(ticket.id)"
                                    @change="toggleTicketSelection(ticket.id)"
                                    @click.stop
                                    class="w-4 h-4 rounded border-dark-border-subtle bg-dark-bg-elevated text-dark-accent-cyan focus:ring-dark-accent-cyan focus:ring-offset-0"
                                />
                            </div>

                            <!-- Ticket Content (clickable) -->
                            <Link
                                :href="route('tickets.show', ticket.id)"
                                class="flex-1"
                            >
                                <div class="flex items-center gap-3 mb-2">
                                    <span class="text-sm font-mono text-dark-accent-cyan">
                                        {{ ticket.display_id }}
                                    </span>
                                        <span
                                            :class="getTypeColor(ticket.type)"
                                            class="px-2 py-0.5 text-xs font-semibold border rounded-lg uppercase"
                                        >
                                            {{ ticket.type }}
                                        </span>
                                        <span
                                            :class="getPriorityColor(ticket.priority)"
                                            class="px-2 py-0.5 text-xs font-semibold rounded-lg uppercase"
                                        >
                                            {{ ticket.priority }}
                                        </span>
                                        <span
                                            :class="getStatusColor(ticket.status)"
                                            class="px-2 py-0.5 text-xs font-semibold rounded-lg"
                                        >
                                            {{ formatStatus(ticket.status) }}
                                        </span>
                                        <!-- Due Date Badge -->
                                        <span
                                            v-if="ticket.due_date && ticket.status !== 'done'"
                                            :class="getDueDateColor(ticket.due_date)"
                                            class="flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-lg border"
                                        >
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            {{ formatDueDate(ticket.due_date) }}
                                        </span>
                                        <!-- Labels -->
                                        <span
                                            v-for="label in ticket.labels"
                                            :key="label.id"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium rounded-full"
                                            :style="{ backgroundColor: label.color + '20', color: label.color, border: '1px solid ' + label.color + '40' }"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :style="{ backgroundColor: label.color }"></span>
                                            {{ label.name }}
                                        </span>
                                    </div>
                                    <h3 class="text-lg font-semibold text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors mb-1">
                                        {{ ticket.title }}
                                    </h3>
                                    <p v-if="ticket.description" class="text-sm text-dark-text-secondary line-clamp-2 mb-2">
                                        {{ ticket.description }}
                                    </p>
                                    <div class="flex items-center gap-4 text-xs text-dark-text-muted">
                                        <span>{{ ticket.project.key }} - {{ ticket.project.name }}</span>
                                        <span v-if="ticket.assignee">Assigned to {{ ticket.assignee.name }}</span>
                                        <span v-else class="italic">Unassigned</span>
                                    </div>
                            </Link>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="tickets.links.length > 3" class="p-4 border-t border-dark-border-subtle">
                        <div class="flex justify-center gap-1">
                            <Link
                                v-for="(link, index) in tickets.links"
                                :key="index"
                                :href="link.url || ''"
                                :class="[
                                    'px-3 py-1 rounded-xl transition-colors',
                                    link.active
                                        ? 'bg-dark-accent-cyan text-dark-bg'
                                        : link.url
                                        ? 'bg-dark-bg-elevated text-dark-text-secondary hover:bg-dark-bg-elevated/80 border border-dark-border-subtle'
                                        : 'bg-dark-bg-elevated text-dark-text-muted cursor-not-allowed border border-dark-border-subtle',
                                ]"
                                :disabled="!link.url"
                                v-html="link.label"
                            />
                        </div>
                    </div>
                </div>

                <!-- Board View (Kanban) -->
                <div v-else class="overflow-x-auto pb-4 bg-dark-bg rounded-xl">
                    <div class="flex gap-4 p-4" style="min-width: max-content;">
                        <div
                            v-for="column in statusColumns"
                            :key="column.key"
                            class="w-80 flex-shrink-0"
                        >
                            <!-- Column Header -->
                            <div
                                class="flex items-center justify-between px-4 py-3 rounded-t-xl bg-dark-bg-surface border border-b-0"
                                :class="getColumnBorderClass(column.key)"
                            >
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-2 h-2 rounded-full"
                                        :class="getColumnIndicatorClass(column.key)"
                                    ></div>
                                    <h3 class="font-semibold text-dark-text-primary">{{ column.label }}</h3>
                                </div>
                                <span class="px-2 py-0.5 text-xs font-medium bg-dark-bg-elevated rounded-full text-dark-text-muted">
                                    {{ ticketsByStatus[column.key]?.length || 0 }}
                                </span>
                            </div>

                            <!-- Column Content (Draggable) -->
                            <draggable
                                v-model="ticketsByStatus[column.key]"
                                :group="{ name: 'tickets' }"
                                item-key="id"
                                handle=".drag-handle"
                                class="bg-dark-bg-elevated border border-t-0 rounded-b-xl p-3 min-h-[500px] space-y-3"
                                :class="getColumnBorderClass(column.key)"
                                ghost-class="opacity-50"
                                drag-class="rotate-2"
                                @start="onDragStart"
                                @end="onDragEnd"
                                @change="(evt: any) => onDragChange(evt, column.key)"
                            >
                                <template #item="{ element: ticket }">
                                    <div class="block bg-dark-bg-surface rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all group">
                                        <!-- Drag Handle Bar -->
                                        <div class="drag-handle flex items-center justify-center py-1 border-b border-dark-border-subtle/50 cursor-grab active:cursor-grabbing hover:bg-dark-bg-elevated/50 rounded-t-xl">
                                            <svg class="w-4 h-4 text-dark-text-muted" viewBox="0 0 24 24" fill="currentColor">
                                                <circle cx="8" cy="8" r="1.5"/>
                                                <circle cx="16" cy="8" r="1.5"/>
                                                <circle cx="8" cy="16" r="1.5"/>
                                                <circle cx="16" cy="16" r="1.5"/>
                                            </svg>
                                        </div>

                                        <!-- Card Content (clickable) -->
                                        <div
                                            @click="(e) => navigateToTicket(e, ticket.id)"
                                            class="block p-4 cursor-pointer"
                                        >
                                            <!-- Header: ID + Type -->
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-xs font-mono text-dark-accent-cyan">
                                                    {{ ticket.display_id }}
                                                </span>
                                                <span
                                                    :class="getTypeColor(ticket.type)"
                                                    class="text-sm"
                                                    :title="ticket.type"
                                                >
                                                    {{ getTypeIcon(ticket.type) }}
                                                </span>
                                            </div>

                                            <!-- Title -->
                                            <h4 class="font-medium text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors mb-2 line-clamp-2">
                                                {{ ticket.title }}
                                            </h4>

                                            <!-- Due Date Warning -->
                                            <div
                                                v-if="ticket.due_date && ticket.status !== 'done'"
                                                :class="getDueDateColor(ticket.due_date)"
                                                class="flex items-center gap-1.5 px-2 py-1 mb-2 text-xs font-medium rounded border"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                {{ formatDueDate(ticket.due_date) }}
                                            </div>

                                            <!-- Labels -->
                                            <div v-if="ticket.labels && ticket.labels.length > 0" class="flex flex-wrap gap-1 mb-2">
                                                <span
                                                    v-for="label in ticket.labels.slice(0, 3)"
                                                    :key="label.id"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-medium rounded-full"
                                                    :style="{ backgroundColor: label.color + '20', color: label.color }"
                                                >
                                                    <span class="w-1.5 h-1.5 rounded-full" :style="{ backgroundColor: label.color }"></span>
                                                    {{ label.name }}
                                                </span>
                                                <span
                                                    v-if="ticket.labels.length > 3"
                                                    class="px-1.5 py-0.5 text-[10px] font-medium bg-dark-bg-elevated text-dark-text-muted rounded-full"
                                                >
                                                    +{{ ticket.labels.length - 3 }}
                                                </span>
                                            </div>

                                            <!-- Footer: Priority + Assignee -->
                                            <div class="flex items-center justify-between">
                                                <span
                                                    :class="getPriorityColor(ticket.priority)"
                                                    class="px-2 py-0.5 text-xs font-medium rounded"
                                                >
                                                    {{ ticket.priority }}
                                                </span>
                                                <div
                                                    v-if="ticket.assignee"
                                                    class="w-6 h-6 rounded-full bg-dark-accent-cyan/20 flex items-center justify-center text-xs font-medium text-dark-accent-cyan"
                                                    :title="ticket.assignee.name"
                                                >
                                                    {{ ticket.assignee.name.charAt(0).toUpperCase() }}
                                                </div>
                                                <div
                                                    v-else
                                                    class="w-6 h-6 rounded-full bg-dark-bg-elevated flex items-center justify-center text-xs text-dark-text-muted"
                                                    title="Unassigned"
                                                >
                                                    ?
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Empty State -->
                                <template #footer>
                                    <div
                                        v-if="!ticketsByStatus[column.key] || ticketsByStatus[column.key].length === 0"
                                        class="flex flex-col items-center justify-center py-8 text-dark-text-muted"
                                    >
                                        <svg class="w-8 h-8 mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        <span class="text-sm">Drop tickets here</span>
                                    </div>
                                </template>
                            </draggable>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Save View Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showSaveViewModal"
                    class="fixed inset-0 z-50 flex items-center justify-center"
                >
                    <!-- Backdrop -->
                    <div
                        class="absolute inset-0 bg-dark-bg/80 backdrop-blur-sm"
                        @click="showSaveViewModal = false"
                    ></div>

                    <!-- Modal Content -->
                    <div class="relative bg-dark-bg-surface border border-dark-border-subtle rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-6 py-4 border-b border-dark-border-subtle">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-dark-accent-cyan/10 rounded-lg">
                                    <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-dark-text-primary">Save Current View</h3>
                            </div>
                            <button
                                @click="showSaveViewModal = false"
                                class="p-1 text-dark-text-muted hover:text-dark-text-primary transition-colors rounded-lg hover:bg-dark-bg-elevated"
                            >
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="p-6">
                            <p class="text-sm text-dark-text-secondary mb-4">
                                Save your current filter configuration as a reusable view.
                            </p>

                            <!-- Active Filters Preview -->
                            <div class="mb-4 p-3 bg-dark-bg-elevated rounded-lg">
                                <span class="text-xs text-dark-text-muted uppercase tracking-wider">Current Filters</span>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <span v-if="filters.project_id" class="px-2 py-1 text-xs bg-dark-accent-cyan/10 text-dark-accent-cyan rounded-lg">
                                        Project: {{ projects.find(p => p.id == filters.project_id)?.name }}
                                    </span>
                                    <span v-if="filters.type" class="px-2 py-1 text-xs bg-dark-accent-magenta/10 text-dark-accent-magenta rounded-lg">
                                        Type: {{ filters.type }}
                                    </span>
                                    <span v-if="filters.status" class="px-2 py-1 text-xs bg-dark-status-success/10 text-dark-status-success rounded-lg">
                                        Status: {{ formatStatus(filters.status) }}
                                    </span>
                                    <span v-if="filters.priority" class="px-2 py-1 text-xs bg-dark-accent-yellow/10 text-dark-accent-yellow rounded-lg">
                                        Priority: {{ filters.priority }}
                                    </span>
                                    <span v-if="filters.search" class="px-2 py-1 text-xs bg-dark-bg-surface text-dark-text-secondary rounded-lg">
                                        Search: "{{ filters.search }}"
                                    </span>
                                    <span v-if="selectedLabelIds.length > 0" class="px-2 py-1 text-xs bg-dark-bg-surface text-dark-text-secondary rounded-lg">
                                        {{ selectedLabelIds.length }} label(s)
                                    </span>
                                </div>
                            </div>

                            <!-- View Name Input -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    View Name
                                </label>
                                <input
                                    v-model="newViewName"
                                    type="text"
                                    placeholder="e.g., My Bugs, High Priority Tasks..."
                                    class="w-full px-4 py-2.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan transition-colors"
                                    @keyup.enter="saveCurrentView"
                                    autofocus
                                />
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 bg-dark-bg-elevated/50 border-t border-dark-border-subtle">
                            <button
                                @click="showSaveViewModal = false"
                                class="px-4 py-2 text-sm font-medium text-dark-text-secondary hover:text-dark-text-primary transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                @click="saveCurrentView"
                                :disabled="!newViewName.trim() || savingView"
                                :class="[
                                    'px-4 py-2 text-sm font-semibold rounded-xl transition-all flex items-center gap-2',
                                    newViewName.trim() && !savingView
                                        ? 'bg-dark-accent-cyan text-dark-bg hover:bg-dark-accent-cyan/90'
                                        : 'bg-dark-bg-elevated text-dark-text-muted cursor-not-allowed'
                                ]"
                            >
                                <svg v-if="savingView" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ savingView ? 'Saving...' : 'Save View' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
