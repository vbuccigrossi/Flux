<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="Profile" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="absolute inset-0 animate-pulse-slow rounded-full bg-dark-accent-primary/20 blur-md"></div>
                    <div class="relative h-2 w-2 rounded-full bg-dark-accent-primary"></div>
                </div>
                <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                    Profile
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <div
                    class="bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle p-4 shadow sm:rounded-xl sm:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle p-4 shadow sm:rounded-xl sm:p-8"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="bg-dark-bg-surface/50 backdrop-blur-sm border border-dark-border-subtle p-4 shadow sm:rounded-xl sm:p-8"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
