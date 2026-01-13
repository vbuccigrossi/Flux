<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';

interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    teams_count: number;
    created_at: string;
}

interface Stats {
    total_users: number;
    total_admins: number;
    total_teams: number;
    total_projects: number;
    total_tickets: number;
}

const props = defineProps<{
    users: User[];
    stats: Stats;
}>();

const showCreateModal = ref(false);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
});

const toggleAdmin = (user: User) => {
    if (confirm(`Are you sure you want to ${user.is_admin ? 'remove' : 'grant'} admin access ${user.is_admin ? 'from' : 'to'} ${user.name}?`)) {
        router.post(route('admin.toggleAdmin', user.id));
    }
};

const deleteUser = (user: User) => {
    if (confirm(`Are you sure you want to delete ${user.name}? This action cannot be undone.`)) {
        router.delete(route('admin.deleteUser', user.id));
    }
};

const submitCreateAdmin = () => {
    createForm.post(route('admin.createAdmin'), {
        onSuccess: () => {
            createForm.reset();
            showCreateModal.value = false;
        },
    });
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};
</script>

<template>
    <Head title="Admin Panel" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="w-2 h-2 rounded-full bg-dark-status-danger animate-pulse"></div>
                <h1 class="text-xl font-bold text-dark-text-primary">Admin Panel</h1>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8 flex justify-between items-start">
                    <div>
                        <p class="mt-2 text-dark-text-secondary">
                            Manage users and view system statistics
                        </p>
                    </div>
                    <button
                        @click="showCreateModal = true"
                        class="px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-xl hover:opacity-90 transition-opacity"
                    >
                        Create Admin User
                    </button>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl p-6 border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="text-dark-text-secondary text-sm font-medium">
                                Total Users
                            </div>
                            <div class="text-3xl font-bold text-dark-text-primary mt-2">
                                {{ stats.total_users }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl p-6 border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/10 to-transparent"></div>
                        <div class="relative">
                            <div class="text-dark-text-secondary text-sm font-medium">
                                Admins
                            </div>
                            <div class="text-3xl font-bold text-dark-accent-cyan mt-2">
                                {{ stats.total_admins }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl p-6 border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="text-dark-text-secondary text-sm font-medium">
                                Teams
                            </div>
                            <div class="text-3xl font-bold text-dark-text-primary mt-2">
                                {{ stats.total_teams }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl p-6 border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="text-dark-text-secondary text-sm font-medium">
                                Projects
                            </div>
                            <div class="text-3xl font-bold text-dark-text-primary mt-2">
                                {{ stats.total_projects }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl p-6 border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="relative">
                            <div class="text-dark-text-secondary text-sm font-medium">
                                Tickets
                            </div>
                            <div class="text-3xl font-bold text-dark-text-primary mt-2">
                                {{ stats.total_tickets }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="bg-dark-bg-surface/50 backdrop-blur-sm rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all">
                    <div class="px-6 py-4 border-b border-dark-border-subtle">
                        <h2 class="text-xl font-semibold text-dark-text-primary">
                            User Management
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-dark-border-subtle">
                            <thead class="bg-dark-bg-base/50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        User
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        Email
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        Teams
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        Joined
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-dark-text-secondary uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-dark-border-subtle">
                                <tr v-for="user in users" :key="user.id" class="hover:bg-dark-bg-base/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-dark-text-primary">
                                            {{ user.name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-dark-text-secondary">
                                            {{ user.email }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-dark-text-secondary">
                                            {{ user.teams_count }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-dark-text-secondary">
                                            {{ formatDate(user.created_at) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            v-if="user.is_admin"
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-dark-accent-cyan/10 text-dark-accent-cyan border border-dark-accent-cyan/20"
                                        >
                                            Admin
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-dark-text-secondary/10 text-dark-text-secondary"
                                        >
                                            User
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end gap-3">
                                            <button
                                                @click="toggleAdmin(user)"
                                                class="text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                                            >
                                                {{ user.is_admin ? 'Remove Admin' : 'Make Admin' }}
                                            </button>
                                            <button
                                                @click="deleteUser(user)"
                                                class="text-dark-status-danger hover:text-dark-status-danger/80 transition-colors"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Admin Modal -->
        <Teleport to="body">
            <div
                v-if="showCreateModal"
                class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50"
                @click.self="showCreateModal = false"
            >
                <div class="bg-dark-bg-surface/90 backdrop-blur-md rounded-xl p-6 w-full max-w-md border border-dark-border-subtle shadow-2xl shadow-dark-accent-cyan/10">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-2 h-2 rounded-full bg-dark-accent-cyan animate-pulse"></div>
                        <h2 class="text-2xl font-bold text-dark-text-primary">
                            Create Admin User
                        </h2>
                    </div>

                    <form @submit.prevent="submitCreateAdmin" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-1">
                                Name
                            </label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                class="w-full px-3 py-2 bg-dark-bg-base/50 border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:ring-2 focus:ring-dark-accent-cyan focus:border-dark-accent-cyan transition-all"
                            />
                            <div v-if="createForm.errors.name" class="text-dark-status-danger text-sm mt-1">
                                {{ createForm.errors.name }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-1">
                                Email
                            </label>
                            <input
                                v-model="createForm.email"
                                type="email"
                                required
                                class="w-full px-3 py-2 bg-dark-bg-base/50 border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:ring-2 focus:ring-dark-accent-cyan focus:border-dark-accent-cyan transition-all"
                            />
                            <div v-if="createForm.errors.email" class="text-dark-status-danger text-sm mt-1">
                                {{ createForm.errors.email }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-dark-text-primary mb-1">
                                Password
                            </label>
                            <input
                                v-model="createForm.password"
                                type="password"
                                required
                                class="w-full px-3 py-2 bg-dark-bg-base/50 border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:ring-2 focus:ring-dark-accent-cyan focus:border-dark-accent-cyan transition-all"
                            />
                            <div v-if="createForm.errors.password" class="text-dark-status-danger text-sm mt-1">
                                {{ createForm.errors.password }}
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 mt-6">
                            <button
                                type="button"
                                @click="showCreateModal = false"
                                class="px-4 py-2 text-dark-text-secondary hover:text-dark-text-primary transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="createForm.processing"
                                class="px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-xl hover:opacity-90 transition-opacity disabled:opacity-50"
                            >
                                {{ createForm.processing ? 'Creating...' : 'Create Admin' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
