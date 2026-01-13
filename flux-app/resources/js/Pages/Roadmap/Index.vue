<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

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

interface RoadmapItem {
    id: number;
    name: string;
    description: string | null;
    status: 'planned' | 'in_progress' | 'completed';
    target_start_date: string | null;
    target_end_date: string | null;
    children?: RoadmapItem[];
}

const props = defineProps<{
    project: Project;
    roadmapItems: RoadmapItem[];
}>();

const showCreateModal = ref(false);

const form = useForm({
    name: '',
    description: '',
    status: 'planned' as 'planned' | 'in_progress' | 'completed',
    target_start_date: '',
    target_end_date: '',
});

const createRoadmapItem = () => {
    form.post(route('roadmap.store', props.project.id), {
        onSuccess: () => {
            showCreateModal.value = false;
            form.reset();
        },
    });
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'completed':
            return 'bg-status-success bg-opacity-20 text-status-success';
        case 'in_progress':
            return 'bg-accent-cyan bg-opacity-20 text-accent-cyan';
        case 'planned':
        default:
            return 'bg-text-muted bg-opacity-20 text-text-muted';
    }
};

const formatDate = (date: string | null) => {
    if (!date) return 'No date';
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="`Roadmap - ${project.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <Link
                    :href="route('projects.show', project.id)"
                    class="text-text-muted hover:text-accent-cyan transition-colors text-sm mb-1 inline-block"
                >
                    ← Back to {{ project.name }}
                </Link>
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-xl text-text-primary leading-tight">
                        Roadmap - {{ project.name }}
                    </h2>
                    <button
                        @click="showCreateModal = true"
                        class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors"
                    >
                        Add Roadmap Item
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-bg-surface overflow-hidden shadow-sm sm:rounded-lg border border-border-subtle">
                    <div class="p-6">
                        <div v-if="roadmapItems.length === 0" class="text-center py-12">
                            <p class="text-text-muted mb-4">No roadmap items yet</p>
                            <button
                                @click="showCreateModal = true"
                                class="text-accent-cyan hover:underline"
                            >
                                Create your first roadmap item
                            </button>
                        </div>

                        <div v-else class="space-y-4">
                            <div
                                v-for="item in roadmapItems"
                                :key="item.id"
                                class="bg-bg-elevated rounded-lg border border-border-subtle p-4"
                            >
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <h3 class="text-lg font-semibold text-text-primary">
                                                {{ item.name }}
                                            </h3>
                                            <span
                                                class="px-2 py-0.5 rounded text-xs font-medium"
                                                :class="getStatusColor(item.status)"
                                            >
                                                {{ item.status.replace('_', ' ') }}
                                            </span>
                                        </div>
                                        <p
                                            v-if="item.description"
                                            class="text-text-secondary text-sm"
                                        >
                                            {{ item.description }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-4 text-sm text-text-muted mt-3">
                                    <div class="flex items-center gap-2">
                                        <span>Start:</span>
                                        <span class="text-text-secondary">
                                            {{ formatDate(item.target_start_date) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span>End:</span>
                                        <span class="text-text-secondary">
                                            {{ formatDate(item.target_end_date) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Child items (if any) -->
                                <div v-if="item.children && item.children.length > 0" class="mt-4 ml-6 space-y-2">
                                    <div
                                        v-for="child in item.children"
                                        :key="child.id"
                                        class="bg-bg-app rounded border border-border-subtle p-3"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span class="text-text-primary font-medium">
                                                {{ child.name }}
                                            </span>
                                            <span
                                                class="px-2 py-0.5 rounded text-xs font-medium"
                                                :class="getStatusColor(child.status)"
                                            >
                                                {{ child.status.replace('_', ' ') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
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
            <div class="bg-bg-surface rounded-lg border border-border-subtle p-6 max-w-lg w-full mx-4">
                <h3 class="text-xl font-semibold text-text-primary mb-4">Create Roadmap Item</h3>

                <form @submit.prevent="createRoadmapItem">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Name
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Description
                            </label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Status
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            >
                                <option value="planned">Planned</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-text-primary mb-2">
                                    Start Date
                                </label>
                                <input
                                    v-model="form.target_start_date"
                                    type="date"
                                    class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text-primary mb-2">
                                    End Date
                                </label>
                                <input
                                    v-model="form.target_end_date"
                                    type="date"
                                    class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="px-4 py-2 bg-bg-elevated border border-border-subtle text-text-secondary rounded-lg hover:border-text-secondary transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors disabled:opacity-50"
                        >
                            {{ form.processing ? 'Creating...' : 'Create' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
