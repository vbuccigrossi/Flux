<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Team {
    id: number;
    name: string;
    slug: string;
    projects_count: number;
    created_at: string;
}

defineProps<{
    teams: Team[];
}>();

const showCreateTeamModal = ref(false);
const showCreateProjectModal = ref(false);
const selectedTeamId = ref<number | null>(null);

const teamForm = useForm({
    name: '',
});

const projectForm = useForm({
    team_id: null as number | null,
    name: '',
    key: '',
    description: '',
});

const createTeam = () => {
    teamForm.post(route('teams.store'), {
        preserveScroll: true,
        onSuccess: () => {
            teamForm.reset();
            showCreateTeamModal.value = false;
        },
    });
};

const openCreateProject = (teamId: number) => {
    selectedTeamId.value = teamId;
    projectForm.team_id = teamId;
    showCreateProjectModal.value = true;
};

const createProject = () => {
    projectForm.post(route('projects.store'), {
        preserveScroll: true,
        onSuccess: () => {
            projectForm.reset();
            showCreateProjectModal.value = false;
            selectedTeamId.value = null;
        },
    });
};

const viewProjects = (teamId: number) => {
    router.get(route('projects.index', { team_id: teamId }));
};
</script>

<template>
    <Head title="Teams" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full bg-dark-accent-yellow animate-pulse"></div>
                <h1 class="text-xl font-bold text-dark-text-primary">Teams</h1>
            </div>
        </template>

        <template #header-actions>
            <button
                @click="showCreateTeamModal = true"
                class="flex items-center gap-2 px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Team
            </button>
        </template>

        <!-- Empty State -->
        <div v-if="teams.length === 0" class="flex flex-col items-center justify-center py-24">
            <div class="w-20 h-20 rounded-2xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle flex items-center justify-center mb-6">
                <svg class="w-10 h-10 text-dark-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-dark-text-primary mb-2">No teams yet</h2>
            <p class="text-dark-text-muted mb-6 text-center max-w-md">
                Teams are the foundation of your workspace. Create a team to start organizing projects and collaborating with others.
            </p>
            <button
                @click="showCreateTeamModal = true"
                class="flex items-center gap-2 px-6 py-3 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Your First Team
            </button>
        </div>

        <!-- Teams Grid -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <div
                v-for="team in teams"
                :key="team.id"
                class="group relative rounded-xl bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all overflow-hidden"
            >
                <!-- Gradient accent on hover -->
                <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 via-transparent to-dark-accent-magenta/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>

                <!-- Card content -->
                <div class="relative p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-lg font-bold text-dark-accent-cyan">
                            {{ team.name.charAt(0) }}
                        </div>
                        <div class="flex items-center gap-1 px-2 py-1 rounded-lg bg-dark-bg-elevated/50 text-xs text-dark-text-muted">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                            </svg>
                            {{ team.projects_count }}
                        </div>
                    </div>

                    <h3 class="text-xl font-semibold text-dark-text-primary mb-1 group-hover:text-dark-accent-cyan transition-colors">
                        {{ team.name }}
                    </h3>
                    <p class="text-dark-text-muted text-sm mb-6">
                        {{ team.projects_count }} {{ team.projects_count === 1 ? 'project' : 'projects' }}
                    </p>

                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('teams.show', team.id)"
                            class="flex-1 flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-dark-bg-elevated/50 border border-dark-border-subtle text-dark-text-secondary hover:text-dark-text-primary hover:border-dark-accent-cyan/30 transition-all text-sm"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Manage
                        </Link>
                        <button
                            @click.stop="openCreateProject(team.id)"
                            class="flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-dark-accent-cyan/10 border border-dark-accent-cyan/20 text-dark-accent-cyan hover:bg-dark-accent-cyan/20 hover:border-dark-accent-cyan/40 transition-all text-sm"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Project
                        </button>
                    </div>
                </div>

                <!-- Bottom accent line -->
                <div class="absolute bottom-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-dark-accent-cyan/30 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
            </div>
        </div>

        <!-- Create Team Modal -->
        <Teleport to="body">
            <div
                v-if="showCreateTeamModal"
                class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50"
                @click.self="showCreateTeamModal = false"
            >
                <div class="relative bg-dark-bg-surface/95 backdrop-blur-xl rounded-2xl border border-dark-border-subtle max-w-md w-full mx-4 shadow-2xl shadow-black/50">
                    <!-- Gradient accent -->
                    <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-dark-accent-cyan/50 to-transparent"></div>

                    <div class="p-8">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 rounded-xl bg-dark-accent-cyan/10 flex items-center justify-center">
                                <svg class="w-5 h-5 text-dark-accent-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <h3 class="text-2xl font-bold text-dark-text-primary">Create New Team</h3>
                        </div>

                        <form @submit.prevent="createTeam">
                            <div class="mb-6">
                                <label for="team-name" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Team Name
                                </label>
                                <input
                                    id="team-name"
                                    v-model="teamForm.name"
                                    type="text"
                                    class="w-full px-4 py-3 bg-dark-bg-elevated/50 border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-all"
                                    placeholder="Enter team name"
                                    required
                                />
                                <p v-if="teamForm.errors.name" class="mt-2 text-sm text-dark-status-danger">
                                    {{ teamForm.errors.name }}
                                </p>
                            </div>

                            <div class="flex justify-end gap-3">
                                <button
                                    type="button"
                                    @click="showCreateTeamModal = false"
                                    class="px-5 py-2.5 text-dark-text-secondary hover:text-dark-text-primary transition-colors"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="teamForm.processing"
                                    class="px-5 py-2.5 bg-dark-accent-cyan text-dark-bg rounded-xl font-medium hover:bg-dark-accent-cyan/90 transition-all disabled:opacity-50"
                                >
                                    {{ teamForm.processing ? 'Creating...' : 'Create Team' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Create Project Modal -->
        <Teleport to="body">
            <div
                v-if="showCreateProjectModal"
                class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50"
                @click.self="showCreateProjectModal = false"
            >
                <div class="relative bg-dark-bg-surface/95 backdrop-blur-xl rounded-2xl border border-dark-border-subtle max-w-lg w-full mx-4 shadow-2xl shadow-black/50">
                    <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-dark-accent-magenta/50 to-transparent"></div>

                    <div class="p-8">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 rounded-xl bg-dark-accent-magenta/10 flex items-center justify-center">
                                <svg class="w-5 h-5 text-dark-accent-magenta" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                </svg>
                            </div>
                            <h3 class="text-2xl font-bold text-dark-text-primary">Create New Project</h3>
                        </div>

                        <form @submit.prevent="createProject">
                            <div class="mb-4">
                                <label for="project-name" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Project Name
                                </label>
                                <input
                                    id="project-name"
                                    v-model="projectForm.name"
                                    type="text"
                                    class="w-full px-4 py-3 bg-dark-bg-elevated/50 border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-all"
                                    placeholder="My Awesome Project"
                                    required
                                />
                                <p v-if="projectForm.errors.name" class="mt-2 text-sm text-dark-status-danger">
                                    {{ projectForm.errors.name }}
                                </p>
                            </div>

                            <div class="mb-4">
                                <label for="project-key" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Project Key
                                </label>
                                <input
                                    id="project-key"
                                    v-model="projectForm.key"
                                    type="text"
                                    class="w-full px-4 py-3 bg-dark-bg-elevated/50 border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-all font-mono uppercase"
                                    placeholder="MAP"
                                    required
                                />
                                <p class="mt-1.5 text-xs text-dark-text-muted">Used as prefix for tickets (e.g., MAP-123)</p>
                                <p v-if="projectForm.errors.key" class="mt-2 text-sm text-dark-status-danger">
                                    {{ projectForm.errors.key }}
                                </p>
                            </div>

                            <div class="mb-6">
                                <label for="project-description" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Description <span class="text-dark-text-muted">(optional)</span>
                                </label>
                                <textarea
                                    id="project-description"
                                    v-model="projectForm.description"
                                    rows="3"
                                    class="w-full px-4 py-3 bg-dark-bg-elevated/50 border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-all resize-none"
                                    placeholder="What is this project about?"
                                ></textarea>
                                <p v-if="projectForm.errors.description" class="mt-2 text-sm text-dark-status-danger">
                                    {{ projectForm.errors.description }}
                                </p>
                            </div>

                            <div class="flex justify-end gap-3">
                                <button
                                    type="button"
                                    @click="showCreateProjectModal = false"
                                    class="px-5 py-2.5 text-dark-text-secondary hover:text-dark-text-primary transition-colors"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="projectForm.processing"
                                    class="px-5 py-2.5 bg-dark-accent-cyan text-dark-bg rounded-xl font-medium hover:bg-dark-accent-cyan/90 transition-all disabled:opacity-50"
                                >
                                    {{ projectForm.processing ? 'Creating...' : 'Create Project' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
