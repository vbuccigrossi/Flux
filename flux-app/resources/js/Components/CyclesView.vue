<script setup lang="ts">
import { useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Cycle {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    goal: string | null;
    status: 'planned' | 'active' | 'completed';
}

const props = defineProps<{
    projectId: number;
    cycles?: Cycle[];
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
    cycleForm.post(route('cycles.store', props.projectId), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            cycleForm.reset();
            router.reload({ only: ['cycles'] });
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
        year: 'numeric',
    });
};
</script>

<template>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-6">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-semibold text-light-text-primary dark:text-dark-text-primary">
                        Sprint Cycles
                    </h3>
                    <p class="text-sm text-light-text-muted dark:text-dark-text-muted">
                        Plan and track your development sprints
                    </p>
                </div>
                <button
                    @click="showCreateModal = true"
                    class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity"
                >
                    + Create Cycle
                </button>
            </div>

            <!-- Empty State -->
            <div v-if="!cycles || cycles.length === 0" class="bg-light-bg-surface dark:bg-dark-bg-surface p-12 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle text-center">
                <svg class="w-16 h-16 mx-auto text-light-text-muted dark:text-dark-text-muted mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-xl font-semibold text-light-text-primary dark:text-dark-text-primary mb-2">No cycles yet</h3>
                <p class="text-light-text-secondary dark:text-dark-text-secondary mb-4">Create your first sprint cycle to start planning iterations</p>
                <button
                    @click="showCreateModal = true"
                    class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity"
                >
                    Create First Cycle
                </button>
            </div>

            <!-- Cycles Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div
                    v-for="cycle in cycles"
                    :key="cycle.id"
                    class="bg-light-bg-surface dark:bg-dark-bg-surface p-6 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle hover:border-light-accent-cyan dark:hover:border-dark-accent-cyan transition-all"
                >
                    <!-- Header -->
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <h4 class="text-lg font-semibold text-light-text-primary dark:text-dark-text-primary mb-1">
                                {{ cycle.name }}
                            </h4>
                            <p class="text-sm text-light-text-muted dark:text-dark-text-muted">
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

                    <!-- Goal -->
                    <div v-if="cycle.goal" class="border-t border-light-border-subtle dark:border-dark-border-subtle pt-3 mt-3">
                        <p class="text-xs text-light-text-muted dark:text-dark-text-muted mb-1">Goal</p>
                        <p class="text-sm text-light-text-secondary dark:text-dark-text-secondary">
                            {{ cycle.goal }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Cycle Modal -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
            @click.self="showCreateModal = false"
        >
            <div class="bg-light-bg-surface dark:bg-dark-bg-surface rounded-lg border border-light-border-subtle dark:border-dark-border-subtle p-6 max-w-lg w-full mx-4">
                <h3 class="text-xl font-semibold text-light-text-primary dark:text-dark-text-primary mb-4">Create Sprint Cycle</h3>

                <form @submit.prevent="createCycle" class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Cycle Name <span class="text-light-status-danger dark:text-dark-status-danger">*</span>
                        </label>
                        <input
                            v-model="cycleForm.name"
                            type="text"
                            required
                            placeholder="e.g., Sprint 1, Q1 2025"
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary placeholder-light-text-muted dark:placeholder-dark-text-muted focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                        />
                        <p v-if="cycleForm.errors.name" class="mt-1 text-xs text-light-status-danger dark:text-dark-status-danger">
                            {{ cycleForm.errors.name }}
                        </p>
                    </div>

                    <!-- Date Range -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                                Start Date <span class="text-light-status-danger dark:text-dark-status-danger">*</span>
                            </label>
                            <input
                                v-model="cycleForm.start_date"
                                type="date"
                                required
                                class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                                End Date <span class="text-light-status-danger dark:text-dark-status-danger">*</span>
                            </label>
                            <input
                                v-model="cycleForm.end_date"
                                type="date"
                                required
                                class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                            />
                        </div>
                    </div>

                    <!-- Goal -->
                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Goal (Optional)
                        </label>
                        <textarea
                            v-model="cycleForm.goal"
                            rows="3"
                            placeholder="What do you want to achieve in this cycle?"
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary placeholder-light-text-muted dark:placeholder-dark-text-muted focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan resize-none"
                        ></textarea>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Status
                        </label>
                        <select
                            v-model="cycleForm.status"
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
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
                            class="px-4 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle text-light-text-secondary dark:text-dark-text-secondary rounded-lg hover:border-light-text-secondary dark:hover:border-dark-text-secondary transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="cycleForm.processing"
                            class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity disabled:opacity-50"
                        >
                            {{ cycleForm.processing ? 'Creating...' : 'Create Cycle' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
