<script setup lang="ts">
interface User {
    id: number;
    name: string;
    email: string;
    assigned_tickets_count: number;
    total_estimate: number;
}

defineProps<{
    projectId: number;
    teamMembers?: User[];
}>();
</script>

<template>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-6">
            <!-- Header -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-light-text-primary dark:text-dark-text-primary">
                    Team Workload
                </h3>
                <p class="text-sm text-light-text-muted dark:text-dark-text-muted">
                    View capacity and work distribution across your team
                </p>
            </div>

            <!-- Empty State -->
            <div v-if="!teamMembers || teamMembers.length === 0" class="bg-light-bg-surface dark:bg-dark-bg-surface p-12 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle text-center">
                <svg class="w-16 h-16 mx-auto text-light-text-muted dark:text-dark-text-muted mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <h3 class="text-xl font-semibold text-light-text-primary dark:text-dark-text-primary mb-2">No team members found</h3>
                <p class="text-light-text-secondary dark:text-dark-text-secondary mb-4">Add team members to your project to see workload distribution</p>
            </div>

            <!-- Workload List -->
            <div v-else class="space-y-4">
                <div
                    v-for="member in teamMembers"
                    :key="member.id"
                    class="bg-light-bg-surface dark:bg-dark-bg-surface p-6 rounded-lg border border-light-border-subtle dark:border-dark-border-subtle"
                >
                    <!-- Member Info -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-full bg-light-accent-cyan dark:bg-dark-accent-cyan flex items-center justify-center text-dark-bg font-semibold text-lg">
                                {{ member.name.charAt(0).toUpperCase() }}
                            </div>
                            <div>
                                <h4 class="text-lg font-semibold text-light-text-primary dark:text-dark-text-primary">
                                    {{ member.name }}
                                </h4>
                                <p class="text-sm text-light-text-muted dark:text-dark-text-muted">
                                    {{ member.email }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <div class="text-xs text-light-text-muted dark:text-dark-text-muted mb-1 uppercase">
                                Assigned Tickets
                            </div>
                            <div class="text-2xl font-bold text-light-text-primary dark:text-dark-text-primary">
                                {{ member.assigned_tickets_count }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-light-text-muted dark:text-dark-text-muted mb-1 uppercase">
                                Total Estimate
                            </div>
                            <div class="text-2xl font-bold text-light-text-primary dark:text-dark-text-primary">
                                {{ member.total_estimate || 0 }}
                                <span class="text-sm text-light-text-muted dark:text-dark-text-muted font-normal">hours</span>
                            </div>
                        </div>
                    </div>

                    <!-- Workload Bar -->
                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-light-text-muted dark:text-dark-text-muted mb-2">
                            <span>Capacity</span>
                            <span>{{ Math.min(((member.total_estimate || 0) / 40) * 100, 100).toFixed(0) }}%</span>
                        </div>
                        <div class="w-full bg-light-bg-elevated dark:bg-dark-bg-elevated rounded-full h-2">
                            <div
                                class="h-2 rounded-full transition-all"
                                :class="(member.total_estimate || 0) > 40 ? 'bg-light-status-danger dark:bg-dark-status-danger' : 'bg-light-accent-cyan dark:bg-dark-accent-cyan'"
                                :style="{ width: `${Math.min(((member.total_estimate || 0) / 40) * 100, 100)}%` }"
                            ></div>
                        </div>
                        <p class="text-xs text-light-text-muted dark:text-dark-text-muted mt-1">
                            Based on 40 hour/week capacity
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
