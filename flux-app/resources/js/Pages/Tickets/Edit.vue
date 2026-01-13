<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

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

interface ParentTicket {
    id: number;
    title: string;
    type: string;
}

interface Ticket {
    id: number;
    title: string;
    description: string | null;
    type: 'epic' | 'story' | 'task' | 'bug';
    status: string;
    priority: 'low' | 'medium' | 'high' | 'urgent';
    display_id: string;
    project: Project;
    assignee_id: number | null;
    parent_id: number | null;
    estimate: number | null;
    due_date: string | null;
}

const props = defineProps<{
    ticket: Ticket;
    users: User[];
    potentialParents: ParentTicket[];
}>();

const form = useForm({
    title: props.ticket.title,
    description: props.ticket.description || '',
    type: props.ticket.type,
    status: props.ticket.status,
    priority: props.ticket.priority,
    assignee_id: props.ticket.assignee_id || '',
    parent_id: props.ticket.parent_id || '',
    estimate: props.ticket.estimate || '',
    due_date: props.ticket.due_date || '',
});

const submit = () => {
    form.put(route('tickets.update', props.ticket.id));
};
</script>

<template>
    <Head :title="`Edit ${ticket.display_id}`" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-dark-accent-cyan animate-pulse"></div>
                    <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                        Edit {{ ticket.display_id }}
                    </h2>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <div class="mb-6">
                    <Link
                        :href="route('tickets.show', ticket.id)"
                        class="text-dark-text-secondary hover:text-dark-accent-cyan transition-colors inline-flex items-center gap-2"
                    >
                        ← Back to Ticket
                    </Link>
                </div>
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Title -->
                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                Title <span class="text-dark-status-error">*</span>
                            </label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                placeholder="Enter ticket title"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan"
                                :class="{ 'border-dark-status-error': form.errors.title }"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-xs text-dark-status-error">
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                Description
                            </label>
                            <textarea
                                v-model="form.description"
                                rows="6"
                                placeholder="Describe the ticket in detail..."
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan resize-none"
                                :class="{ 'border-dark-status-error': form.errors.description }"
                            ></textarea>
                            <p v-if="form.errors.description" class="mt-1 text-xs text-dark-status-error">
                                {{ form.errors.description }}
                            </p>
                        </div>

                        <!-- Type and Priority Row -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Type -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Type <span class="text-dark-status-error">*</span>
                                </label>
                                <select
                                    v-model="form.type"
                                    required
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.type }"
                                >
                                    <option value="task">Task</option>
                                    <option value="story">Story</option>
                                    <option value="bug">Bug</option>
                                    <option value="epic">Epic</option>
                                </select>
                                <p v-if="form.errors.type" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.type }}
                                </p>
                            </div>

                            <!-- Priority -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Priority <span class="text-dark-status-error">*</span>
                                </label>
                                <select
                                    v-model="form.priority"
                                    required
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.priority }"
                                >
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <p v-if="form.errors.priority" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.priority }}
                                </p>
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                Status <span class="text-dark-status-error">*</span>
                            </label>
                            <select
                                v-model="form.status"
                                required
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                :class="{ 'border-dark-status-error': form.errors.status }"
                            >
                                <option value="to_do">To Do</option>
                                <option value="in_progress">In Progress</option>
                                <option value="in_review">In Review</option>
                                <option value="blocked">Blocked</option>
                                <option value="done">Done</option>
                            </select>
                            <p v-if="form.errors.status" class="mt-1 text-xs text-dark-status-error">
                                {{ form.errors.status }}
                            </p>
                        </div>

                        <!-- Assignee and Estimate Row -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Assignee -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Assignee
                                </label>
                                <select
                                    v-model="form.assignee_id"
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.assignee_id }"
                                >
                                    <option value="">Unassigned</option>
                                    <option v-for="user in users" :key="user.id" :value="user.id">
                                        {{ user.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.assignee_id" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.assignee_id }}
                                </p>
                            </div>

                            <!-- Estimate -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Estimate (hours)
                                </label>
                                <input
                                    v-model="form.estimate"
                                    type="number"
                                    step="0.5"
                                    min="0"
                                    placeholder="0.0"
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.estimate }"
                                />
                                <p v-if="form.errors.estimate" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.estimate }}
                                </p>
                            </div>
                        </div>

                        <!-- Parent and Due Date Row -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Parent Ticket -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Parent Ticket
                                </label>
                                <select
                                    v-model="form.parent_id"
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.parent_id }"
                                >
                                    <option value="">No Parent</option>
                                    <option v-for="parent in potentialParents" :key="parent.id" :value="parent.id">
                                        {{ parent.title }} ({{ parent.type }})
                                    </option>
                                </select>
                                <p v-if="form.errors.parent_id" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.parent_id }}
                                </p>
                            </div>

                            <!-- Due Date -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-primary mb-2">
                                    Due Date
                                </label>
                                <input
                                    v-model="form.due_date"
                                    type="date"
                                    class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-cyan"
                                    :class="{ 'border-dark-status-error': form.errors.due_date }"
                                />
                                <p v-if="form.errors.due_date" class="mt-1 text-xs text-dark-status-error">
                                    {{ form.errors.due_date }}
                                </p>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex justify-end gap-3 pt-4 border-t border-dark-border-subtle">
                            <Link
                                :href="route('tickets.show', ticket.id)"
                                class="px-4 py-2 bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-secondary rounded-xl hover:border-dark-text-secondary transition-colors"
                            >
                                Cancel
                            </Link>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:bg-dark-accent-cyan/90 transition-colors disabled:opacity-50"
                            >
                                {{ form.processing ? 'Saving...' : 'Save Changes' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
