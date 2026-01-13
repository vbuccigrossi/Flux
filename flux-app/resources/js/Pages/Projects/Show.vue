<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, nextTick, watch } from 'vue';
import Sortable from 'sortablejs';
import CyclesView from '@/Components/CyclesView.vue';
import RoadmapView from '@/Components/RoadmapView.vue';
import WorkloadView from '@/Components/WorkloadView.vue';

interface Team {
    id: number;
    name: string;
}

interface User {
    id: number;
    name: string;
    email: string;
}

interface Ticket {
    id: number;
    title: string;
    type: 'epic' | 'story' | 'task' | 'bug';
    priority: 'low' | 'medium' | 'high' | 'urgent';
    display_id: string;
    assignee: User | null;
    reporter: User;
    sequence: number;
}

interface Column {
    id: number;
    name: string;
    sort_order: number;
    wip_limit: number | null;
    category: 'todo' | 'in_progress' | 'done';
    tickets: Ticket[];
}

interface Board {
    id: number;
    name: string;
    view_type: string;
    columns?: Column[];
}

interface Project {
    id: number;
    name: string;
    key: string;
    description: string | null;
    is_active: boolean;
    team: Team;
    boards: Board[];
}

interface Cycle {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    goal: string | null;
    status: 'planned' | 'active' | 'completed';
}

interface RoadmapItem {
    id: number;
    title: string;
    description: string | null;
    start_date: string;
    end_date: string;
    status: 'planned' | 'in_progress' | 'completed';
}

interface TeamMember {
    id: number;
    name: string;
    email: string;
    assigned_tickets_count: number;
    total_estimate: number;
}

const props = defineProps<{
    project: Project;
    boardData?: Board;
    users: User[];
    cycles?: Cycle[];
    roadmapItems?: RoadmapItem[];
    teamMembers?: TeamMember[];
}>();

const activeTab = ref('board');
const showBoardModal = ref(false);
const columns = ref<Column[]>(props.boardData?.columns || []);
const creatingInColumn = ref<number | null>(null);
const newTicketTitle = ref('');

// Filter state
const filters = ref({
    assignee: null as number | null,
    priority: null as string | null,
    type: null as string | null,
    search: '',
});

const showFilters = ref(false);

const boardForm = useForm({
    name: 'Main Board',
});

const quickCreateForm = useForm({
    title: '',
    project_id: props.project.id,
    column_id: null as number | null,
    type: 'task' as 'epic' | 'story' | 'task' | 'bug',
    priority: 'medium' as 'low' | 'medium' | 'high' | 'urgent',
    description: '',
    assignee_id: null as number | null,
});

const mainBoard = computed(() => props.project.boards[0] || null);

// Watch for boardData changes and update columns
watch(() => props.boardData, (newBoardData) => {
    if (newBoardData?.columns) {
        columns.value = newBoardData.columns;
        // Re-initialize drag and drop when columns update
        initDragAndDrop();
    }
}, { deep: true });

// Filtered columns with filtered tickets
const filteredColumns = computed(() => {
    return columns.value.map(column => ({
        ...column,
        tickets: column.tickets.filter(ticket => {
            // Search filter
            if (filters.value.search && !ticket.title.toLowerCase().includes(filters.value.search.toLowerCase())) {
                return false;
            }

            // Assignee filter
            if (filters.value.assignee && ticket.assignee?.id !== filters.value.assignee) {
                return false;
            }

            // Priority filter
            if (filters.value.priority && ticket.priority !== filters.value.priority) {
                return false;
            }

            // Type filter
            if (filters.value.type && ticket.type !== filters.value.type) {
                return false;
            }

            return true;
        })
    }));
});

// Get unique assignees from all tickets
const allAssignees = computed(() => {
    const assignees = new Map();
    columns.value.forEach(column => {
        column.tickets.forEach(ticket => {
            if (ticket.assignee) {
                assignees.set(ticket.assignee.id, ticket.assignee);
            }
        });
    });
    return Array.from(assignees.values());
});

// Clear all filters
const clearFilters = () => {
    filters.value = {
        assignee: null,
        priority: null,
        type: null,
        search: '',
    };
};

// Check if any filters are active
const hasActiveFilters = computed(() => {
    return filters.value.assignee !== null ||
           filters.value.priority !== null ||
           filters.value.type !== null ||
           filters.value.search !== '';
});

const createBoard = () => {
    boardForm.post(route('boards.store', props.project.id), {
        onSuccess: () => {
            showBoardModal.value = false;
            boardForm.reset();
        },
    });
};

const startCreatingTicket = (columnId: number) => {
    creatingInColumn.value = columnId;
    quickCreateForm.column_id = columnId;
    setTimeout(() => {
        document.getElementById(`quick-create-${columnId}`)?.focus();
    }, 100);
};

const cancelCreatingTicket = () => {
    creatingInColumn.value = null;
    quickCreateForm.reset();
    quickCreateForm.project_id = props.project.id;
};

const quickCreateTicket = (columnId: number) => {
    if (!quickCreateForm.title.trim()) return;

    quickCreateForm.column_id = columnId;
    quickCreateForm.post(route('tickets.store'), {
        preserveScroll: true,
        onSuccess: () => {
            quickCreateForm.reset();
            quickCreateForm.project_id = props.project.id;
            creatingInColumn.value = null;
            // Reload the entire project page to get updated board data
            router.reload();
        },
        onError: (errors) => {
            console.error('Ticket creation error:', errors);
        },
    });
};

// Initialize drag-and-drop after component mounts
const initDragAndDrop = () => {
    nextTick(() => {
        columns.value.forEach((column) => {
            const el = document.getElementById(`column-${column.id}`);
            if (!el) return;

            new Sortable(el, {
                group: 'tickets',
                animation: 150,
                ghostClass: 'opacity-30',
                dragClass: 'opacity-0',
                onEnd: (evt) => {
                    const ticketId = parseInt(evt.item.dataset.ticketId || '0');
                    const newColumnId = parseInt(evt.to.dataset.columnId || '0');
                    const newIndex = evt.newIndex || 0;

                    if (!ticketId || !newColumnId) return;

                    // Update ticket position
                    moveTicket(ticketId, newColumnId, newIndex);
                },
            });
        });
    });
};

// Move ticket to new column
const moveTicket = (ticketId: number, columnId: number, sequence: number) => {
    if (!mainBoard.value) return;

    router.post(
        route('boards.moveTicket', [props.project.id, mainBoard.value.id]),
        {
            ticket_id: ticketId,
            column_id: columnId,
            sequence: sequence,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                // Reload the page data
                router.reload({ only: ['boardData'] });
            },
        }
    );
};

// Initialize drag and drop when board data is loaded
if (props.boardData?.columns) {
    setTimeout(() => {
        initDragAndDrop();
    }, 100);
}

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'border-l-dark-accent-magenta';
        case 'story':
            return 'border-l-dark-accent-cyan';
        case 'task':
            return 'border-l-dark-accent-yellow';
        case 'bug':
            return 'border-l-dark-status-danger';
        default:
            return 'border-l-dark-border-subtle';
    }
};

const getPriorityColor = (priority: string) => {
    switch (priority) {
        case 'urgent':
            return 'text-dark-status-danger';
        case 'high':
            return 'text-dark-accent-magenta';
        case 'medium':
            return 'text-dark-accent-yellow';
        case 'low':
            return 'text-dark-text-secondary';
        default:
            return 'text-dark-text-secondary';
    }
};

const getColumnHeaderColor = (category: string) => {
    switch (category) {
        case 'todo':
            return 'border-t-dark-text-secondary';
        case 'in_progress':
            return 'border-t-dark-accent-cyan';
        case 'done':
            return 'border-t-dark-status-success';
        default:
            return 'border-t-dark-border-subtle';
    }
};
</script>

<template>
    <Head :title="`${project.name}`" />

    <AppLayout>
        <template #header>
            <div>
                <Link
                    :href="route('projects.index', { team_id: project.team.id })"
                    class="text-dark-text-muted hover:text-dark-accent-cyan transition-colors text-sm mb-1 inline-block"
                >
                    ← Back to {{ project.team.name }} Projects
                </Link>
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full bg-dark-accent-cyan animate-pulse"></div>
                        <span class="inline-block px-3 py-1 bg-dark-accent-cyan/20 text-dark-accent-cyan text-sm font-mono rounded-lg border border-dark-accent-cyan/30">
                            {{ project.key }}
                        </span>
                    </div>
                    <h2 class="font-semibold text-xl text-dark-text-primary leading-tight">
                        {{ project.name }}
                    </h2>
                    <span
                        v-if="!project.is_active"
                        class="px-2 py-1 bg-dark-status-warning/20 text-dark-status-warning text-xs rounded-lg border border-dark-status-warning/30"
                    >
                        Archived
                    </span>
                </div>
            </div>
        </template>

        <!-- Cyberpunk Tab Navigation -->
        <div class="border-b border-dark-border-subtle bg-dark-bg-surface/50 backdrop-blur-sm">
            <div class="max-w-[1800px] mx-auto px-6">
                <nav class="flex gap-6" aria-label="Tabs">
                    <button
                        @click="activeTab = 'board'"
                        :class="[
                            'relative py-4 px-1 text-sm font-medium transition-all border-b-2',
                            activeTab === 'board'
                                ? 'border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                : 'border-transparent text-dark-text-muted hover:text-dark-text-primary hover:border-dark-border-subtle'
                        ]"
                    >
                        Board
                    </button>
                    <button
                        @click="activeTab = 'cycles'"
                        :class="[
                            'relative py-4 px-1 text-sm font-medium transition-all border-b-2',
                            activeTab === 'cycles'
                                ? 'border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                : 'border-transparent text-dark-text-muted hover:text-dark-text-primary hover:border-dark-border-subtle'
                        ]"
                    >
                        Cycles
                    </button>
                    <button
                        @click="activeTab = 'roadmap'"
                        :class="[
                            'relative py-4 px-1 text-sm font-medium transition-all border-b-2',
                            activeTab === 'roadmap'
                                ? 'border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                : 'border-transparent text-dark-text-muted hover:text-dark-text-primary hover:border-dark-border-subtle'
                        ]"
                    >
                        Roadmap
                    </button>
                    <button
                        @click="activeTab = 'workload'"
                        :class="[
                            'relative py-4 px-1 text-sm font-medium transition-all border-b-2',
                            activeTab === 'workload'
                                ? 'border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                : 'border-transparent text-dark-text-muted hover:text-dark-text-primary hover:border-dark-border-subtle'
                        ]"
                    >
                        Workload
                    </button>
                    <button
                        @click="activeTab = 'automations'"
                        :class="[
                            'relative py-4 px-1 text-sm font-medium transition-all border-b-2',
                            activeTab === 'automations'
                                ? 'border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                : 'border-transparent text-dark-text-muted hover:text-dark-text-primary hover:border-dark-border-subtle'
                        ]"
                    >
                        Automations
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tab Content -->
        <div>
            <!-- Board Tab -->
            <div v-if="activeTab === 'board'">
                <!-- No Board State -->
                <div v-if="!mainBoard" class="py-24">
                    <div class="max-w-md mx-auto text-center">
                        <h3 class="text-lg font-semibold text-dark-text-primary mb-2">
                            No board created yet
                        </h3>
                        <p class="text-dark-text-muted mb-6">
                            Create a board to start organizing your project's work
                        </p>
                        <button
                            @click="showBoardModal = true"
                            class="px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:shadow-[0_0_20px_rgba(0,255,255,0.4)] transition-all"
                        >
                            Create Board
                        </button>
                    </div>
                </div>

                <!-- Kanban Board View -->
                <div v-else-if="boardData?.columns" class="py-6">
                    <div class="mx-auto max-w-[1800px] px-6">
                        <!-- Filter Bar -->
                        <div class="mb-4 flex items-center gap-3">
                            <!-- Search -->
                            <div class="flex-1 max-w-md">
                                <input
                                    v-model="filters.search"
                                    type="text"
                                    placeholder="Search tickets..."
                                    class="w-full px-3 py-2 text-sm bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:border-dark-accent-cyan/30 focus:outline-none focus:shadow-[0_0_10px_rgba(0,255,255,0.2)] transition-all"
                                />
                            </div>

                            <!-- Filter Toggle Button -->
                            <button
                                @click="showFilters = !showFilters"
                                :class="[
                                    'px-3 py-2 text-sm rounded-xl border transition-all flex items-center gap-2',
                                    hasActiveFilters
                                        ? 'bg-dark-accent-cyan/10 border-dark-accent-cyan text-dark-accent-cyan shadow-[0_0_10px_rgba(0,255,255,0.2)]'
                                        : 'bg-dark-bg-surface/50 backdrop-blur-sm border-dark-border-subtle text-dark-text-secondary hover:border-dark-accent-cyan/30'
                                ]"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                Filters
                                <span v-if="hasActiveFilters" class="px-1.5 py-0.5 text-xs bg-dark-accent-cyan text-dark-bg rounded-full">
                                    {{ [filters.assignee, filters.priority, filters.type].filter(f => f !== null).length }}
                                </span>
                            </button>

                            <!-- Clear Filters -->
                            <button
                                v-if="hasActiveFilters"
                                @click="clearFilters"
                                class="px-3 py-2 text-sm text-dark-text-muted hover:text-dark-text-primary transition-colors"
                            >
                                Clear
                            </button>
                        </div>

                        <!-- Filter Options (Expandable) -->
                        <div v-if="showFilters" class="mb-4 p-4 bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <!-- Assignee Filter -->
                                <div>
                                    <label class="block text-xs font-medium text-dark-text-secondary mb-2">
                                        Assignee
                                    </label>
                                    <select
                                        v-model="filters.assignee"
                                        class="w-full px-3 py-2 text-sm bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan/30 focus:outline-none focus:shadow-[0_0_10px_rgba(0,255,255,0.2)] transition-all"
                                    >
                                        <option :value="null">All assignees</option>
                                        <option v-for="assignee in allAssignees" :key="assignee.id" :value="assignee.id">
                                            {{ assignee.name }}
                                        </option>
                                    </select>
                                </div>

                                <!-- Priority Filter -->
                                <div>
                                    <label class="block text-xs font-medium text-dark-text-secondary mb-2">
                                        Priority
                                    </label>
                                    <select
                                        v-model="filters.priority"
                                        class="w-full px-3 py-2 text-sm bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan/30 focus:outline-none focus:shadow-[0_0_10px_rgba(0,255,255,0.2)] transition-all"
                                    >
                                        <option :value="null">All priorities</option>
                                        <option value="urgent">Urgent</option>
                                        <option value="high">High</option>
                                        <option value="medium">Medium</option>
                                        <option value="low">Low</option>
                                    </select>
                                </div>

                                <!-- Type Filter -->
                                <div>
                                    <label class="block text-xs font-medium text-dark-text-secondary mb-2">
                                        Type
                                    </label>
                                    <select
                                        v-model="filters.type"
                                        class="w-full px-3 py-2 text-sm bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan/30 focus:outline-none focus:shadow-[0_0_10px_rgba(0,255,255,0.2)] transition-all"
                                    >
                                        <option :value="null">All types</option>
                                        <option value="epic">Epic</option>
                                        <option value="story">Story</option>
                                        <option value="task">Task</option>
                                        <option value="bug">Bug</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Kanban Board -->
                        <div class="flex gap-4 overflow-x-auto pb-4">
                            <div
                                v-for="column in filteredColumns"
                                :key="column.id"
                                class="flex-shrink-0 w-80"
                            >
                                <!-- Column Header -->
                                <div
                                    :class="getColumnHeaderColor(column.category)"
                                    class="bg-dark-bg-surface/50 backdrop-blur-sm border-t-4 rounded-t-xl p-4 border-b border-dark-border-subtle"
                                >
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-semibold text-dark-text-primary">
                                            {{ column.name }}
                                        </h3>
                                        <span class="text-sm text-dark-text-muted">
                                            {{ column.tickets.length }}
                                            <span v-if="column.wip_limit">
                                                / {{ column.wip_limit }}
                                            </span>
                                        </span>
                                    </div>
                                    <div v-if="column.wip_limit && column.tickets.length >= column.wip_limit" class="text-xs text-dark-status-danger">
                                        WIP Limit Reached
                                    </div>
                                </div>

                                <!-- Tickets Container -->
                                <div
                                    :id="`column-${column.id}`"
                                    :data-column-id="column.id"
                                    class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-b-xl p-4 min-h-[500px] space-y-3"
                                >
                                    <!-- Ticket Card -->
                                    <div
                                        v-for="ticket in column.tickets"
                                        :key="ticket.id"
                                        :data-ticket-id="ticket.id"
                                        class="bg-dark-bg-elevated border border-dark-border-subtle rounded-xl p-3 cursor-move hover:border-dark-accent-cyan/30 hover:shadow-[0_0_15px_rgba(0,255,255,0.15)] transition-all group"
                                        :class="getTypeColor(ticket.type)"
                                        style="border-left-width: 4px"
                                    >
                                        <Link
                                            :href="route('tickets.show', ticket.id)"
                                            class="block"
                                        >
                                            <!-- Ticket Header -->
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-xs font-mono text-dark-accent-cyan">
                                                    {{ ticket.display_id }}
                                                </span>
                                                <span
                                                    :class="getPriorityColor(ticket.priority)"
                                                    class="text-xs uppercase font-semibold"
                                                >
                                                    {{ ticket.priority }}
                                                </span>
                                            </div>

                                            <!-- Ticket Title -->
                                            <h4 class="text-sm font-medium text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors mb-2 line-clamp-2">
                                                {{ ticket.title }}
                                            </h4>

                                            <!-- Ticket Footer -->
                                            <div class="flex items-center justify-between text-xs text-dark-text-muted">
                                                <span class="uppercase">{{ ticket.type }}</span>
                                                <span v-if="ticket.assignee">
                                                    {{ ticket.assignee.name.split(' ')[0] }}
                                                </span>
                                                <span v-else class="italic">Unassigned</span>
                                            </div>
                                        </Link>
                                    </div>

                                    <!-- Empty State -->
                                    <div
                                        v-if="column.tickets.length === 0 && creatingInColumn !== column.id"
                                        class="text-center py-8 text-dark-text-muted text-sm"
                                    >
                                        No tickets
                                    </div>

                                    <!-- Quick Create Form -->
                                    <div v-if="creatingInColumn === column.id" class="bg-dark-bg-elevated border-2 border-dark-accent-cyan rounded-xl p-3 space-y-3 shadow-[0_0_20px_rgba(0,255,255,0.2)]">
                                        <!-- Title -->
                                        <input
                                            :id="`quick-create-${column.id}`"
                                            v-model="quickCreateForm.title"
                                            type="text"
                                            placeholder="Issue title..."
                                            class="w-full bg-transparent text-dark-text-primary text-sm outline-none placeholder-dark-text-muted border-b border-dark-border-subtle pb-2"
                                            @keydown.esc="cancelCreatingTicket"
                                        />

                                        <!-- Description -->
                                        <textarea
                                            v-model="quickCreateForm.description"
                                            placeholder="Add description (optional)..."
                                            rows="2"
                                            class="w-full bg-transparent text-dark-text-primary text-sm outline-none placeholder-dark-text-muted resize-none"
                                            @keydown.esc="cancelCreatingTicket"
                                        ></textarea>

                                        <!-- Type and Priority -->
                                        <div class="flex items-center gap-2">
                                            <div class="flex gap-1">
                                                <button
                                                    v-for="type in ['task', 'bug', 'story']"
                                                    :key="type"
                                                    @click="quickCreateForm.type = type as any"
                                                    :class="[
                                                        'px-2 py-1 text-xs rounded-lg transition-all',
                                                        quickCreateForm.type === type
                                                            ? 'bg-dark-accent-cyan text-dark-bg shadow-[0_0_10px_rgba(0,255,255,0.3)]'
                                                            : 'text-dark-text-muted hover:bg-dark-bg-surface'
                                                    ]"
                                                >
                                                    {{ type }}
                                                </button>
                                            </div>
                                            <select
                                                v-model="quickCreateForm.priority"
                                                class="text-xs bg-dark-bg-surface border border-dark-border-subtle rounded-lg px-2 py-1 text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan/30"
                                            >
                                                <option value="low">Low</option>
                                                <option value="medium">Medium</option>
                                                <option value="high">High</option>
                                                <option value="urgent">Urgent</option>
                                            </select>
                                        </div>

                                        <!-- Assignee -->
                                        <select
                                            v-model="quickCreateForm.assignee_id"
                                            class="w-full text-xs bg-dark-bg-surface border border-dark-border-subtle rounded-lg px-2 py-1.5 text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan/30"
                                        >
                                            <option :value="null">Unassigned</option>
                                            <option v-for="user in users" :key="user.id" :value="user.id">
                                                {{ user.name }}
                                            </option>
                                        </select>

                                        <!-- Actions -->
                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-dark-border-subtle">
                                            <button
                                                @click="cancelCreatingTicket"
                                                class="px-3 py-1.5 text-xs text-dark-text-muted hover:text-dark-text-primary transition-colors"
                                            >
                                                Cancel
                                            </button>
                                            <button
                                                @click="quickCreateTicket(column.id)"
                                                :disabled="!quickCreateForm.title.trim()"
                                                class="px-3 py-1.5 text-xs bg-dark-accent-cyan text-dark-bg rounded-lg hover:shadow-[0_0_15px_rgba(0,255,255,0.4)] disabled:opacity-50 transition-all font-medium"
                                            >
                                                Create Issue
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Add Ticket Button -->
                                    <button
                                        v-if="creatingInColumn !== column.id"
                                        @click="startCreatingTicket(column.id)"
                                        class="w-full py-2 text-sm text-dark-text-muted hover:text-dark-accent-cyan hover:bg-dark-bg-elevated rounded-xl transition-all flex items-center justify-center gap-1"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                        New issue
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Board exists but not loaded -->
                <div v-else class="py-24">
                    <div class="max-w-md mx-auto text-center">
                        <p class="text-dark-text-muted">
                            Loading board...
                        </p>
                    </div>
                </div>
            </div>

            <!-- Cycles Tab -->
            <div v-if="activeTab === 'cycles'">
                <CyclesView :project-id="project.id" :cycles="cycles" />
            </div>

            <!-- Roadmap Tab -->
            <div v-if="activeTab === 'roadmap'">
                <RoadmapView :project-id="project.id" :roadmap-items="roadmapItems" />
            </div>

            <!-- Workload Tab -->
            <div v-if="activeTab === 'workload'">
                <WorkloadView :project-id="project.id" :team-members="teamMembers" />
            </div>

            <!-- Automations Tab -->
            <div v-if="activeTab === 'automations'" class="py-24">
                <div class="max-w-md mx-auto text-center">
                    <h3 class="text-lg font-semibold text-dark-text-primary mb-2">
                        Automations
                    </h3>
                    <p class="text-dark-text-muted mb-6">
                        Set up workflow automations and rules
                    </p>
                    <p class="text-dark-text-muted text-sm">
                        Coming soon
                    </p>
                </div>
            </div>
        </div>

        <!-- Create Board Modal -->
        <div
            v-if="showBoardModal"
            class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50"
            @click.self="showBoardModal = false"
        >
            <div class="bg-dark-bg-surface rounded-xl border border-dark-border-subtle p-6 max-w-md w-full mx-4 shadow-[0_0_40px_rgba(0,255,255,0.1)]">
                <h3 class="text-xl font-semibold text-dark-text-primary mb-4">Create Board</h3>

                <form @submit.prevent="createBoard">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-dark-text-primary mb-2">
                            Board Name
                        </label>
                        <input
                            v-model="boardForm.name"
                            type="text"
                            required
                            class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan/30 focus:shadow-[0_0_10px_rgba(0,255,255,0.2)] transition-all"
                        />
                    </div>

                    <div class="flex justify-end gap-3">
                        <button
                            type="button"
                            @click="showBoardModal = false"
                            class="px-4 py-2 bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-secondary rounded-xl hover:border-dark-text-secondary transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="boardForm.processing"
                            class="px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:shadow-[0_0_20px_rgba(0,255,255,0.4)] transition-all disabled:opacity-50"
                        >
                            {{ boardForm.processing ? 'Creating...' : 'Create Board' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.sortable-ghost {
    opacity: 0.3;
}

.sortable-drag {
    opacity: 0;
}
</style>
