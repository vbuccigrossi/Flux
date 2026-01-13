<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
    pivot: {
        role: 'owner' | 'admin' | 'member';
    };
}

interface Project {
    id: number;
    name: string;
    key: string;
}

interface Team {
    id: number;
    name: string;
    slug: string;
    users: User[];
    projects: Project[];
}

const props = defineProps<{
    team: Team;
}>();

const showAddMemberModal = ref(false);

const addMemberForm = useForm({
    email: '',
    role: 'member' as 'member' | 'admin' | 'owner',
});

const addMember = () => {
    addMemberForm.post(route('teams.addMember', props.team.id), {
        preserveScroll: true,
        onSuccess: () => {
            addMemberForm.reset();
            showAddMemberModal.value = false;
        },
    });
};

const removeMember = (userId: number) => {
    if (confirm('Are you sure you want to remove this member from the team?')) {
        useForm({}).delete(route('teams.removeMember', [props.team.id, userId]), {
            preserveScroll: true,
        });
    }
};

const getRoleBadgeColor = (role: string) => {
    switch (role) {
        case 'owner':
            return 'bg-dark-accent-magenta/10 text-dark-accent-magenta';
        case 'admin':
            return 'bg-dark-accent-cyan/10 text-dark-accent-cyan';
        default:
            return 'bg-dark-text-muted/10 text-dark-text-muted';
    }
};
</script>

<template>
    <Head :title="team.name" />

    <AppLayout>
        <template #header>
            <div>
                <Link
                    :href="route('teams.index')"
                    class="text-dark-text-muted hover:text-dark-accent-cyan transition-colors text-sm mb-1 inline-block"
                >
                    ← Back to Teams
                </Link>
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <div class="absolute -inset-1 bg-dark-accent-cyan/20 rounded-full blur"></div>
                        <div class="relative w-2 h-2 bg-dark-accent-cyan rounded-full animate-pulse"></div>
                    </div>
                    <h2 class="font-semibold text-xl text-dark-text-primary leading-tight">
                        {{ team.name }}
                    </h2>
                </div>
            </div>
        </template>

        <template #header-actions>
            <button
                @click="showAddMemberModal = true"
                class="flex items-center gap-2 px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Member
            </button>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Team Members -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm overflow-hidden shadow-sm sm:rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-dark-text-primary mb-4">
                            Team Members ({{ team.users.length }})
                        </h3>

                        <div class="space-y-3">
                            <div
                                v-for="user in team.users"
                                :key="user.id"
                                class="flex items-center justify-between p-4 bg-dark-bg-elevated rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors"
                            >
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-full bg-dark-accent-cyan flex items-center justify-center text-white font-semibold">
                                        {{ user.name.charAt(0).toUpperCase() }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-dark-text-primary">
                                            {{ user.name }}
                                        </p>
                                        <p class="text-xs text-dark-text-muted">
                                            {{ user.email }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span
                                        :class="getRoleBadgeColor(user.pivot.role)"
                                        class="px-3 py-1 text-xs font-semibold rounded-full uppercase"
                                    >
                                        {{ user.pivot.role }}
                                    </span>
                                    <button
                                        @click="removeMember(user.id)"
                                        class="px-3 py-1.5 text-xs text-dark-status-danger hover:bg-dark-status-danger/10 rounded transition-colors"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Team Projects -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm overflow-hidden shadow-sm sm:rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-dark-text-primary">
                                Projects ({{ team.projects.length }})
                            </h3>
                            <Link
                                :href="route('projects.index', { team_id: team.id })"
                                class="text-sm text-dark-accent-cyan hover:underline"
                            >
                                View All →
                            </Link>
                        </div>

                        <div v-if="team.projects.length === 0" class="text-center py-8">
                            <p class="text-dark-text-muted text-sm">
                                No projects yet
                            </p>
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <Link
                                v-for="project in team.projects"
                                :key="project.id"
                                :href="route('projects.show', project.id)"
                                class="p-4 bg-dark-bg-elevated rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all"
                            >
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="px-2 py-1 bg-dark-accent-cyan bg-opacity-20 text-dark-accent-cyan text-xs font-mono rounded">
                                        {{ project.key }}
                                    </span>
                                </div>
                                <p class="text-sm font-medium text-dark-text-primary">
                                    {{ project.name }}
                                </p>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Member Modal -->
        <Teleport to="body">
            <div
                v-if="showAddMemberModal"
                class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50"
                @click.self="showAddMemberModal = false"
            >
                <div class="bg-dark-bg-elevated/90 backdrop-blur-md p-8 rounded-xl border border-dark-border-subtle shadow-2xl max-w-md w-full mx-4">
                    <h3 class="text-2xl font-bold text-dark-text-primary mb-6">Add Team Member</h3>
                    <form @submit.prevent="addMember">
                        <div class="mb-4">
                            <label for="member-email" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Email Address
                            </label>
                            <input
                                id="member-email"
                                v-model="addMemberForm.email"
                                type="email"
                                class="w-full px-4 py-2 bg-dark-bg-surface border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-colors"
                                placeholder="user@example.com"
                                required
                            />
                            <p v-if="addMemberForm.errors.email" class="mt-2 text-sm text-dark-status-danger">
                                {{ addMemberForm.errors.email }}
                            </p>
                        </div>
                        <div class="mb-6">
                            <label for="member-role" class="block text-sm font-medium text-dark-text-secondary mb-2">
                                Role
                            </label>
                            <select
                                id="member-role"
                                v-model="addMemberForm.role"
                                class="w-full px-4 py-2 bg-dark-bg-surface border border-dark-border-subtle rounded-xl text-dark-text-primary focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none transition-colors"
                            >
                                <option value="member">Member</option>
                                <option value="admin">Admin</option>
                                <option value="owner">Owner</option>
                            </select>
                            <p class="mt-1 text-xs text-dark-text-muted">
                                Owners and admins can manage team members and settings
                            </p>
                        </div>
                        <div class="flex justify-end gap-3">
                            <button
                                type="button"
                                @click="showAddMemberModal = false"
                                class="px-4 py-2 bg-dark-bg-surface text-dark-text-secondary rounded-xl hover:bg-dark-border-subtle transition-all"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="addMemberForm.processing"
                                class="px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-xl hover:opacity-90 transition-all disabled:opacity-50"
                            >
                                {{ addMemberForm.processing ? 'Adding...' : 'Add Member' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
