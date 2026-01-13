<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, nextTick } from 'vue';
import Sortable from 'sortablejs';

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
    columns: Column[];
}

interface Project {
    id: number;
    name: string;
    key: string;
}

const props = defineProps<{
    project: Project;
    board: Board;
}>();

const columns = ref(props.board.columns);

// Initialize drag-and-drop after component mounts
const initDragAndDrop = () => {
    nextTick(() => {
        columns.value.forEach((column, index) => {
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
    router.post(
        route('boards.moveTicket', [props.project.id, props.board.id]),
        {
            ticket_id: ticketId,
            column_id: columnId,
            sequence: sequence,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                // Reload the page data
                router.reload({ only: ['board'] });
            },
        }
    );
};

// Initialize on mount
setTimeout(() => {
    initDragAndDrop();
}, 100);

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'border-l-accent-magenta';
        case 'story':
            return 'border-l-accent-cyan';
        case 'task':
            return 'border-l-accent-yellow';
        case 'bug':
            return 'border-l-status-error';
        default:
            return 'border-l-border-subtle';
    }
};

const getPriorityColor = (priority: string) => {
    switch (priority) {
        case 'urgent':
            return 'text-status-error';
        case 'high':
            return 'text-accent-magenta';
        case 'medium':
            return 'text-accent-yellow';
        case 'low':
            return 'text-text-secondary';
        default:
            return 'text-text-secondary';
    }
};

const getColumnHeaderColor = (category: string) => {
    switch (category) {
        case 'todo':
            return 'border-t-text-secondary';
        case 'in_progress':
            return 'border-t-accent-cyan';
        case 'done':
            return 'border-t-status-success';
        default:
            return 'border-t-border-subtle';
    }
};
</script>

<template>
    <Head :title="`${board.name} - ${project.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <Link
                        :href="route('projects.show', project.id)"
                        class="text-text-secondary hover:text-accent-cyan transition-colors"
                    >
                        ← Back to Project
                    </Link>
                    <div>
                        <h2 class="text-xl font-semibold leading-tight text-text-primary">
                            {{ board.name }}
                        </h2>
                        <p class="text-sm text-text-muted">
                            {{ project.key }} - {{ project.name }}
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-[1800px] px-6">
                <!-- Kanban Board -->
                <div class="flex gap-4 overflow-x-auto pb-4">
                    <div
                        v-for="column in columns"
                        :key="column.id"
                        class="flex-shrink-0 w-80"
                    >
                        <!-- Column Header -->
                        <div
                            :class="getColumnHeaderColor(column.category)"
                            class="bg-bg-surface border-t-4 rounded-t-lg p-4 border-b border-border-subtle"
                        >
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-semibold text-text-primary">
                                    {{ column.name }}
                                </h3>
                                <span class="text-sm text-text-muted">
                                    {{ column.tickets.length }}
                                    <span v-if="column.wip_limit">
                                        / {{ column.wip_limit }}
                                    </span>
                                </span>
                            </div>
                            <div v-if="column.wip_limit && column.tickets.length >= column.wip_limit" class="text-xs text-status-error">
                                WIP Limit Reached
                            </div>
                        </div>

                        <!-- Tickets Container -->
                        <div
                            :id="`column-${column.id}`"
                            :data-column-id="column.id"
                            class="bg-bg-surface/50 rounded-b-lg p-4 min-h-[500px] space-y-3"
                        >
                            <!-- Ticket Card -->
                            <div
                                v-for="ticket in column.tickets"
                                :key="ticket.id"
                                :data-ticket-id="ticket.id"
                                class="bg-bg-elevated border border-border-subtle rounded-lg p-3 cursor-move hover:border-accent-cyan transition-all group"
                                :class="getTypeColor(ticket.type)"
                                style="border-left-width: 4px"
                            >
                                <Link
                                    :href="route('tickets.show', ticket.id)"
                                    class="block"
                                >
                                    <!-- Ticket Header -->
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-mono text-accent-cyan">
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
                                    <h4 class="text-sm font-medium text-text-primary group-hover:text-accent-cyan transition-colors mb-2 line-clamp-2">
                                        {{ ticket.title }}
                                    </h4>

                                    <!-- Ticket Footer -->
                                    <div class="flex items-center justify-between text-xs text-text-muted">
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
                                v-if="column.tickets.length === 0"
                                class="text-center py-8 text-text-muted text-sm"
                            >
                                No tickets
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.sortable-ghost {
    opacity: 0.3;
}

.sortable-drag {
    opacity: 0;
}
</style>
