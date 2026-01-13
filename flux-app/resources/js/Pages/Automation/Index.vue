<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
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

interface Column {
    id: number;
    name: string;
}

interface Board {
    id: number;
    name: string;
    columns: Column[];
}

interface AutomationRule {
    id: number;
    name: string;
    trigger_type: string;
    trigger_config: any;
    actions_config: any[];
    is_active: boolean;
    created_at: string;
}

const props = defineProps<{
    project: Project;
    rules: AutomationRule[];
    boards: Board[];
}>();

const showCreateModal = ref(false);

const form = useForm({
    name: '',
    trigger_type: 'ticket_moved',
    trigger_config: {} as any,
    actions_config: [] as any[],
    is_active: true,
});

// Simplified form state
const triggerColumnId = ref<number | null>(null);
const actionType = ref('set_priority');
const actionValue = ref('');

const createRule = () => {
    // Build trigger config
    const triggerConfig: any = {};
    if (form.trigger_type === 'ticket_moved' && triggerColumnId.value) {
        triggerConfig.to_column_id = triggerColumnId.value;
    }

    // Build actions config
    const actionsConfig = [];
    if (actionType.value && actionValue.value) {
        actionsConfig.push({
            action: actionType.value,
            value: actionValue.value,
        });
    }

    form.trigger_config = triggerConfig;
    form.actions_config = actionsConfig;

    form.post(route('automations.store', props.project.id), {
        onSuccess: () => {
            showCreateModal.value = false;
            form.reset();
            triggerColumnId.value = null;
            actionValue.value = '';
        },
    });
};

const toggleRule = (ruleId: number) => {
    router.post(route('automations.toggle', [props.project.id, ruleId]));
};

const deleteRule = (ruleId: number) => {
    if (confirm('Are you sure you want to delete this automation rule?')) {
        router.delete(route('automations.destroy', [props.project.id, ruleId]));
    }
};

const getTriggerDescription = (rule: AutomationRule) => {
    switch (rule.trigger_type) {
        case 'ticket_moved':
            if (rule.trigger_config?.to_column_id) {
                const column = props.boards.flatMap(b => b.columns).find(c => c.id === rule.trigger_config.to_column_id);
                return `When ticket moves to "${column?.name || 'Unknown'}"`;
            }
            return 'When ticket is moved';
        case 'ticket_created':
            return 'When ticket is created';
        case 'ticket_assigned':
            return 'When ticket is assigned';
        default:
            return rule.trigger_type;
    }
};

const getActionsDescription = (actions: any[]) => {
    return actions.map(action => {
        switch (action.action) {
            case 'set_priority':
                return `Set priority to ${action.value}`;
            case 'set_assignee':
                return `Assign to user ${action.value}`;
            case 'move_to_column':
                return `Move to column ${action.value}`;
            case 'add_comment':
                return `Add comment: "${action.value}"`;
            case 'set_status':
                return `Set status to ${action.value}`;
            default:
                return action.action;
        }
    }).join(', ');
};
</script>

<template>
    <Head :title="`Automations - ${project.name}`" />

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
                        Automation Rules
                    </h2>
                    <button
                        @click="showCreateModal = true"
                        class="px-4 py-2 bg-accent-cyan text-bg-app font-semibold rounded-lg hover:bg-accent-cyan/90 transition-colors"
                    >
                        Create Rule
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div v-if="rules.length === 0" class="text-center py-12 bg-bg-surface rounded-lg border border-border-subtle">
                    <p class="text-text-muted mb-4">No automation rules yet</p>
                    <button
                        @click="showCreateModal = true"
                        class="text-accent-cyan hover:underline"
                    >
                        Create your first automation rule
                    </button>
                </div>

                <div v-else class="space-y-4">
                    <div
                        v-for="rule in rules"
                        :key="rule.id"
                        class="bg-bg-surface rounded-lg border border-border-subtle p-6"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-semibold text-text-primary">
                                        {{ rule.name }}
                                    </h3>
                                    <button
                                        @click="toggleRule(rule.id)"
                                        :class="rule.is_active
                                            ? 'bg-status-success bg-opacity-20 text-status-success'
                                            : 'bg-text-muted bg-opacity-20 text-text-muted'"
                                        class="px-3 py-1 text-xs font-medium rounded-full"
                                    >
                                        {{ rule.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </div>

                                <div class="space-y-1 text-sm">
                                    <div class="flex items-center gap-2">
                                        <span class="text-text-muted">Trigger:</span>
                                        <span class="text-text-secondary">{{ getTriggerDescription(rule) }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-text-muted">Actions:</span>
                                        <span class="text-text-secondary">{{ getActionsDescription(rule.actions_config) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    @click="deleteRule(rule.id)"
                                    class="px-3 py-1.5 text-status-error hover:bg-status-error hover:bg-opacity-10 rounded transition-colors"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Modal (Simplified) -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
            @click.self="showCreateModal = false"
        >
            <div class="bg-bg-surface rounded-lg border border-border-subtle p-6 max-w-lg w-full mx-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-xl font-semibold text-text-primary mb-4">Create Automation Rule</h3>

                <form @submit.prevent="createRule">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Rule Name
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="e.g., Auto-prioritize reviewed tickets"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Trigger
                            </label>
                            <select
                                v-model="form.trigger_type"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            >
                                <option value="ticket_moved">When ticket moves to column</option>
                                <option value="ticket_created">When ticket is created</option>
                                <option value="ticket_assigned">When ticket is assigned</option>
                            </select>
                        </div>

                        <div v-if="form.trigger_type === 'ticket_moved'">
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                To Column
                            </label>
                            <select
                                v-model="triggerColumnId"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            >
                                <option :value="null">Any column</option>
                                <optgroup v-for="board in boards" :key="board.id" :label="board.name">
                                    <option v-for="column in board.columns" :key="column.id" :value="column.id">
                                        {{ column.name }}
                                    </option>
                                </optgroup>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text-primary mb-2">
                                Action
                            </label>
                            <select
                                v-model="actionType"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan mb-2"
                            >
                                <option value="set_priority">Set priority</option>
                                <option value="add_comment">Add comment</option>
                                <option value="set_status">Set status</option>
                            </select>

                            <input
                                v-if="actionType === 'set_priority'"
                                v-model="actionValue"
                                type="text"
                                placeholder="low, medium, high, or urgent"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            />
                            <textarea
                                v-else-if="actionType === 'add_comment'"
                                v-model="actionValue"
                                rows="2"
                                placeholder="Comment text"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            ></textarea>
                            <input
                                v-else
                                v-model="actionValue"
                                type="text"
                                placeholder="Action value"
                                class="w-full px-3 py-2 bg-bg-elevated border border-border-subtle rounded-lg text-text-primary focus:outline-none focus:border-accent-cyan"
                            />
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
                            {{ form.processing ? 'Creating...' : 'Create Rule' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
