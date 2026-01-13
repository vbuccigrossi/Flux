<script setup lang="ts">
import { useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface RoadmapItem {
    id: number;
    title: string;
    description: string | null;
    start_date: string;
    end_date: string;
    status: 'planned' | 'in_progress' | 'completed';
}

const props = defineProps<{
    projectId: number;
    roadmapItems?: RoadmapItem[];
}>();

const showCreateModal = ref(false);

const roadmapForm = useForm({
    title: '',
    description: '',
    start_date: '',
    end_date: '',
    status: 'planned' as 'planned' | 'in_progress' | 'completed',
});

const createRoadmapItem = () => {
    roadmapForm.post(route('roadmap.store', props.projectId), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            roadmapForm.reset();
            router.reload({ only: ['roadmapItems'] });
        },
    });
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'in_progress':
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
                        Project Roadmap
                    </h3>
                    <p class="text-sm text-light-text-muted dark:text-dark-text-muted">
                        Plan and visualize your project milestones
                    </p>
                </div>
                <button
                    @click="showCreateModal = true"
                    class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity"
                >
                    + Add Milestone
                </button>
            </div>

            <!-- Empty State -->
            <div v-if="!roadmapItems || roadmapItems.length === 0" class="bg-light-bg-surface dark:bg-dark-bg-surface p-12 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle text-center">
                <svg class="w-16 h-16 mx-auto text-light-text-muted dark:text-dark-text-muted mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                <h3 class="text-xl font-semibold text-light-text-primary dark:text-dark-text-primary mb-2">No roadmap items yet</h3>
                <p class="text-light-text-secondary dark:text-dark-text-secondary mb-4">Add milestones to visualize your project timeline</p>
                <button
                    @click="showCreateModal = true"
                    class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity"
                >
                    Add First Milestone
                </button>
            </div>

            <!-- Timeline View -->
            <div v-else class="space-y-4">
                <div
                    v-for="(item, index) in roadmapItems"
                    :key="item.id"
                    class="relative"
                >
                    <!-- Timeline Line -->
                    <div v-if="index < roadmapItems.length - 1" class="absolute left-6 top-12 bottom-0 w-0.5 bg-light-border-subtle dark:border-dark-border-subtle"></div>

                    <!-- Item Card -->
                    <div class="flex gap-4">
                        <!-- Timeline Dot -->
                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-light-accent-cyan dark:bg-dark-accent-cyan flex items-center justify-center text-white font-semibold z-10">
                            {{ index + 1 }}
                        </div>

                        <!-- Content -->
                        <div class="flex-1 bg-light-bg-surface dark:bg-dark-bg-surface p-6 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle">
                            <div class="flex items-start justify-between mb-2">
                                <h4 class="text-lg font-semibold text-light-text-primary dark:text-dark-text-primary">
                                    {{ item.title }}
                                </h4>
                                <span
                                    :class="getStatusColor(item.status)"
                                    class="px-2 py-1 text-xs font-semibold rounded uppercase whitespace-nowrap ml-4"
                                >
                                    {{ item.status.replace('_', ' ') }}
                                </span>
                            </div>
                            <p v-if="item.description" class="text-sm text-light-text-secondary dark:text-dark-text-secondary mb-3">
                                {{ item.description }}
                            </p>
                            <div class="flex items-center gap-4 text-xs text-light-text-muted dark:text-dark-text-muted">
                                <span>{{ formatDate(item.start_date) }} → {{ formatDate(item.end_date) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
            @click.self="showCreateModal = false"
        >
            <div class="bg-light-bg-surface dark:bg-dark-bg-surface rounded-lg border border-light-border-subtle dark:border-dark-border-subtle p-6 max-w-lg w-full mx-4">
                <h3 class="text-xl font-semibold text-light-text-primary dark:text-dark-text-primary mb-4">Add Roadmap Milestone</h3>

                <form @submit.prevent="createRoadmapItem" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Title <span class="text-light-status-danger dark:text-dark-status-danger">*</span>
                        </label>
                        <input
                            v-model="roadmapForm.title"
                            type="text"
                            required
                            placeholder="e.g., V1.0 Release, Beta Launch"
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary placeholder-light-text-muted dark:placeholder-dark-text-muted focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Description (Optional)
                        </label>
                        <textarea
                            v-model="roadmapForm.description"
                            rows="3"
                            placeholder="Describe this milestone..."
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary placeholder-light-text-muted dark:placeholder-dark-text-muted focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan resize-none"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                                Start Date <span class="text-light-status-danger dark:text-dark-status-danger">*</span>
                            </label>
                            <input
                                v-model="roadmapForm.start_date"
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
                                v-model="roadmapForm.end_date"
                                type="date"
                                required
                                class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-light-text-primary dark:text-dark-text-primary mb-2">
                            Status
                        </label>
                        <select
                            v-model="roadmapForm.status"
                            class="w-full px-3 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border border-light-border-subtle dark:border-dark-border-subtle rounded-lg text-light-text-primary dark:text-dark-text-primary focus:outline-none focus:border-light-accent-cyan dark:focus:border-dark-accent-cyan"
                        >
                            <option value="planned">Planned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>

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
                            :disabled="roadmapForm.processing"
                            class="px-4 py-2 bg-light-accent-cyan dark:bg-dark-accent-cyan text-dark-bg font-semibold rounded-lg hover:opacity-90 transition-opacity disabled:opacity-50"
                        >
                            {{ roadmapForm.processing ? 'Adding...' : 'Add Milestone' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
