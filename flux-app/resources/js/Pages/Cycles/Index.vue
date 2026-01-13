<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Project {
    id: number;
    name: string;
    key: string;
}

interface Cycle {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    goal: string | null;
    status: 'planned' | 'active' | 'completed';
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

const props = defineProps<{
    project: Project;
    cycles: Cycle[];
}>();

const showCreateModal = ref(false);

const cycleForm = useForm({
    name: '',
    start_date: '',
    end_date: '',
    goal: '',
    status: 'planned' as 'planned' | 'active' | 'completed',
});

const createCycle = () => {
    cycleForm.post(route('cycles.store', props.project.id), {
        onSuccess: () => {
            showCreateModal.value = false;
            cycleForm.reset();
        },
    });
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'active':
            return 'bg-light-accent-cyan/10 dark:bg-dark-accent-cyan/10 text-light-accent-cyan dark:text-dark-accent-cyan';
        case 'completed':
            return 'bg-light-status-success/10 dark:bg-dark-status-success/10 text-light-status-success dark:text-dark-status-success';
        case 'planned':
            return 'bg-light-text-secondary/10 dark:bg-dark-text-secondary/10 text-light-text-secondary dark:text-dark-text-secondary';
        default:
            return 'bg-light-bg-elevated dark:bg-dark-bg-elevated text-light-text-secondary dark:text-dark-text-secondary';
    }
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head :title="`Cycles - ${project.name}`" />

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
                            Cycles
                        </h2>
                        <p class="text-sm text-text-muted">
                            {{ project.key }} - {{ project.name }}
                        </p>
                    </div>
                </div>
                <button
                    @click="showCreateModal = true"
                    class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors"
                >
                    Create Cycle
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div v-if="cycles.length === 0" class="bg-bg-surface p-12 rounded-lg border border-border-subtle text-center">
                    <h3 class="text-xl font-semibold text-text-primary mb-2">No cycles yet</h3>
                    <p class="text-text-secondary mb-4">Create your first cycle to start planning sprints</p>
                    <button
                        @click="showCreateModal = true"
                        class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors"
                    >
                        Create Cycle
                    </button>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Link
                        v-for="cycle in cycles"
                        :key="cycle.id"
                        :href="route('cycles.show', [project.id, cycle.id])"
                        class="bg-bg-surface p-6 rounded-lg border border-border-subtle hover:border-accent-cyan transition-all group"
                    >
                        <!-- Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-text-primary group-hover:text-accent-cyan transition-colors mb-1">
                                    {{ cycle.name }}
                                </h3>
                                <p class="text-sm text-text-muted">
                                    {{ formatDate(cycle.start_date) }} - {{ formatDate(cycle.end_date) }}
                                </p>
                            </div>
                            <span
                                :class="getStatusColor(cycle.status)"
                                class="px-2 py-1 text-xs font-semibold rounded uppercase"
                            >
                                {{ cycle.status }}
                            </span>
                        </div>

                        <!-- Progress Bar -->
                        <div class="mb-4">
                            <div class="flex justify-between text-sm mb-2">
                                <span class="text-text-secondary">Progress</span>
                                <span class="text-text-primary font-semibold">{{ cycle.completion_percentage }}%</span>
                            </div>
                            <div class="w-full bg-bg-elevated rounded-full h-2">
                                <div
                                    class="bg-accent-cyan h-2 rounded-full transition-all"
                                    :style="{ width: `${cycle.completion_percentage}%` }"
                                ></div>
                            </div>
                        </div>

                        <!-- Stats -->
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <div class="text-xs text-text-muted mb-1">Points</div>
                                <div class="text-lg font-semibold text-text-primary">
                                    {{ cycle.completed_points }}<span class="text-text-secondary text-sm">/{{ cycle.total_points }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-text-muted mb-1">Tickets</div>
                                <div class="text-lg font-semibold text-text-primary">
                                    {{ cycle.ticket_counts.done }}<span class="text-text-secondary text-sm">/{{ cycle.ticket_counts.total }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Goal Preview -->
                        <div v-if="cycle.goal" class="border-t border-border-subtle pt-3">
                            <p class="text-xs text-text-muted mb-1">Goal</p>
                            <p class="text-sm text-text-secondary line-clamp-2">
                                {{ cycle.goal }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Create Cycle Modal -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
            @click.self="showCreateModal = false"
        >
            <div class="bg-bg-surface rounded-lg border border-border-subtle p-6 max-w-lg w-full mx-4">
                <h3 class="text-xl font-semibold text-text-primary mb-4">Create Cycle</h3>

                <form @submit.prevent="createCycle" class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-text-primary mb-2">
                            Cycle Name <span class="text-status-error">*</span>
                        </label>
                        <input
                            v-model="cycleForm.name"
                            type="text"
                            required
                            placeholder="e.g., Sprint 1, Q1 2025"
                            class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary placeholder-text-muted focus:outline-none focus:border-accent-cyan"
                            :class="{ 'border-status-error': cycleForm.errors.name }"
                        />
                        <p v-if="cycleForm.errors.name" class="mt-1 text-xs text-status-error">
                            {{ cycleForm.errors.name }}
                        </p>
                    </div>

                    <!-- Date Range -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Start Date <span class="text-status-error">*</span>
                            </label>
                            <input
                                v-model="cycleForm.start_date"
                                type="date"
                                required
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                                :class="{ 'border-status-error': cycleForm.errors.start_date }"
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                End Date <span class="text-status-error">*</span>
                            </label>
                            <input
                                v-model="cycleForm.end_date"
                                type="date"
                                required
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                                :class="{ 'border-status-error': cycleForm.errors.end_date }"
                            />
                        </div>
                    </div>

                    <!-- Goal -->
                    <div>
                        <label class="block text-sm font-medium text-text-primary mb-2">
                            Goal (Optional)
                        </label>
                        <textarea
                            v-model="cycleForm.goal"
                            rows="3"
                            placeholder="What do you want to achieve in this cycle?"
                            class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary placeholder-text-muted focus:outline-none focus:border-accent-cyan resize-none"
                        ></textarea>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-text-primary mb-2">
                            Status
                        </label>
                        <select
                            v-model="cycleForm.status"
                            class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                        >
                            <option value="planned">Planned</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end gap-3 pt-4">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="px-4 py-2 bg-bg-elevated border border-border-subtle text-text-secondary rounded-lg hover:border-text-secondary transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="cycleForm.processing"
                            class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors disabled:opacity-50"
                        >
                            {{ cycleForm.processing ? 'Creating...' : 'Create Cycle' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
