<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm, Link, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

interface Team {
    id: number;
    name: string;
    slug: string;
}

interface Project {
    id: number;
    name: string;
    key: string;
    description: string | null;
    is_active: boolean;
    created_at: string;
    tickets_count?: number;
    team?: Team;
}

const props = defineProps<{
    team: Team | null;
    projects: Project[];
}>();

const page = usePage();
const allTeams = computed(() => (page.props.teams as Team[]) || []);

const showCreateModal = ref(false);
const selectedTeamId = ref<number | null>(props.team?.id || (allTeams.value[0]?.id || null));

const form = useForm({
    team_id: selectedTeamId.value,
    name: '',
    key: '',
    description: '',
});

const createProject = () => {
    form.team_id = selectedTeamId.value;
    form.post(route('projects.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'key', 'description');
            showCreateModal.value = false;
        },
    });
};

const pageTitle = computed(() => {
    return props.team ? `${props.team.name} - Projects` : 'All Projects';
});
</script>

<template>
    <Head :title="pageTitle" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full bg-dark-accent-magenta animate-pulse"></div>
                <h1 class="text-xl font-bold text-dark-text-primary">{{ team ? team.name : 'All Projects' }}</h1>
            </div>
        </template>

        <template #header-actions>
            <button
                v-if="allTeams.length > 0"
                @click="showCreateModal = true"
                class="flex items-center gap-2 px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                New Project
            </button>
        </template>

        <!-- Back to Team Link (only when viewing specific team) -->
        <div v-if="team" class="mb-4">
            <Link
                :href="route('teams.show', team.id)"
                class="text-dark-text-muted hover:text-dark-accent-cyan transition-colors text-sm inline-flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to {{ team.name }}
            </Link>
        </div>

        <!-- Empty State -->
        <div v-if="projects.length === 0" class="flex flex-col items-center justify-center py-24">
            <div class="w-20 h-20 rounded-2xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle flex items-center justify-center mb-6">
                <svg class="w-10 h-10 text-dark-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-dark-text-primary mb-2">No projects yet</h2>
            <p class="text-dark-text-muted mb-6 text-center max-w-md">
                {{ team ? `Create your first project in ${team.name}` : 'Create a project to start organizing your work' }}
            </p>
            <button
                v-if="allTeams.length > 0"
                @click="showCreateModal = true"
                class="flex items-center gap-2 px-6 py-3 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Your First Project
            </button>
            <Link
                v-else
                :href="route('teams.index')"
                class="flex items-center gap-2 px-6 py-3 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                Create a Team First
            </Link>
        </div>

        <!-- Projects Grid -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <Link
                v-for="project in projects"
                :key="project.id"
                :href="route('projects.show', project.id)"
                class="group relative rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all overflow-hidden"
            >
                <!-- Gradient accent on hover -->
                <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 via-transparent to-dark-accent-magenta/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>

                <div class="relative p-5">
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-sm font-bold text-dark-accent-cyan border border-dark-accent-cyan/20">
                            {{ project.key }}
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                v-if="!project.is_active"
                                class="text-xs text-dark-status-warning px-2 py-1 bg-dark-status-warning/10 rounded-lg"
                            >
                                Archived
                            </span>
                            <span v-if="project.tickets_count !== undefined" class="flex items-center gap-1 px-2 py-1 rounded-lg bg-dark-bg-elevated/50 text-xs text-dark-text-muted">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                {{ project.tickets_count }}
                            </span>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-dark-text-primary mb-1 group-hover:text-dark-accent-cyan transition-colors">
                        {{ project.name }}
                    </h3>
                    <p v-if="project.description" class="text-sm text-dark-text-muted line-clamp-2 mb-3">
                        {{ project.description }}
                    </p>
                    <p v-if="!team && project.team" class="text-xs text-dark-text-muted">
                        {{ project.team.name }}
                    </p>
                </div>

                <!-- Bottom accent line -->
                <div class="absolute bottom-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-dark-accent-cyan/30 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
            </Link>
        </div>

        <!-- Create Project Modal -->
        <Teleport to="body">
            <div
                v-if="showCreateModal"
                class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50"
                @click.self="showCreateModal = false"
            >
                <div class="bg-dark-bg-elevated/90 backdrop-blur-md p-8 rounded-xl border border-dark-border-subtle max-w-lg w-full mx-4 shadow-2xl">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-2 h-2 rounded-full bg-dark-accent-cyan animate-pulse"></div>
                        <h3 class="text-2xl font-bold text-dark-text-primary">Create New Project</h3>
                    </div>
                    <form @submit.prevent="createProject">
                        <!-- Team Selector (only when viewing all projects) -->
                        <div v-if="!team" class="mb-4">
                            <label for="team_id" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Team
                            </label>
                            <select
                                id="team_id"
                                v-model="selectedTeamId"
                                class="w-full px-4 py-2 bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none"
                                required
                            >
                                <option v-for="t in allTeams" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Project Name
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="w-full px-4 py-2 bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none"
                                placeholder="My Awesome Project"
                                required
                            />
                            <p v-if="form.errors.name" class="mt-2 text-sm text-dark-status-danger">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="mb-4">
                            <label for="key" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Project Key (2-5 uppercase letters)
                            </label>
                            <input
                                id="key"
                                v-model="form.key"
                                type="text"
                                maxlength="5"
                                class="w-full px-4 py-2 bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl text-dark-text-primary font-mono focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none uppercase"
                                placeholder="PROJ"
                                required
                            />
                            <p class="mt-1 text-xs text-dark-text-muted">
                                Used for ticket IDs (e.g., {{ form.key || 'PROJ' }}-123)
                            </p>
                            <p v-if="form.errors.key" class="mt-2 text-sm text-dark-status-danger">
                                {{ form.errors.key }}
                            </p>
                        </div>

                        <div class="mb-6">
                            <label for="description" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Description (optional)
                            </label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                class="w-full px-4 py-2 bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none"
                                placeholder="What is this project about?"
                            ></textarea>
                            <p v-if="form.errors.description" class="mt-2 text-sm text-dark-status-danger">
                                {{ form.errors.description }}
                            </p>
                        </div>

                        <div class="flex justify-end gap-3">
                            <button
                                type="button"
                                @click="showCreateModal = false"
                                class="px-4 py-2 bg-dark-bg-surface/50 backdrop-blur-sm text-dark-text-secondary rounded-xl hover:bg-dark-border-subtle transition-all"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-xl hover:opacity-90 transition-all disabled:opacity-50"
                            >
                                {{ form.processing ? 'Creating...' : 'Create Project' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
