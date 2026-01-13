<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch, nextTick } from 'vue';
import axios from 'axios';

interface Project {
    id: number;
    name: string;
    key: string;
}

interface User {
    id: number;
    name: string;
    email: string;
}

interface Label {
    id: number;
    name: string;
    color: string;
    description: string | null;
}

interface Comment {
    id: number;
    body: string;
    user: User;
    created_at: string;
}

interface ActivityLog {
    id: number;
    action: string;
    user: User | null;
    data: any;
    created_at: string;
}

interface Ticket {
    id: number;
    title: string;
    description: string;
    type: 'epic' | 'story' | 'task' | 'bug';
    status: string;
    priority: 'low' | 'medium' | 'high' | 'urgent';
    display_id: string;
    project: Project;
    assignee: User | null;
    reporter: User;
    estimate: number | null;
    due_date: string | null;
    parent: Ticket | null;
    children: Ticket[];
    labels: Label[];
    comments: Comment[];
    activity_logs: ActivityLog[];
    created_at: string;
    updated_at: string;
}

interface TimeEntry {
    id: number;
    user: User;
    minutes: number;
    total_minutes: number;
    description: string | null;
    date: string;
    is_running: boolean;
    started_at: string | null;
    formatted_duration: string;
}

const props = defineProps<{
    ticket: Ticket;
    projectLabels: Label[];
    teamUsers: User[];
    watchers: User[];
    isWatching: boolean;
    timeEntries: TimeEntry[];
    totalTimeLogged: number;
    formattedTotalTime: string;
}>();

// Labels state
const ticketLabels = ref<Label[]>(props.ticket.labels || []);
const showLabelSelector = ref(false);
const savingLabels = ref(false);

// Watchers state
const ticketWatchers = ref<User[]>(props.watchers || []);
const isWatching = ref(props.isWatching);
const showWatcherSelector = ref(false);
const togglingWatch = ref(false);

const toggleWatch = async () => {
    togglingWatch.value = true;
    try {
        const response = await axios.post(route('tickets.watch.toggle', props.ticket.id));
        isWatching.value = response.data.watching;
        if (response.data.watching) {
            // Add current user to watchers if not present
            const currentUser = (props.teamUsers || []).find(u => u.id === props.ticket.reporter.id || true);
            // Refresh watchers from server
            const watchersResponse = await axios.get(route('tickets.watchers.index', props.ticket.id));
            ticketWatchers.value = watchersResponse.data.watchers;
        } else {
            // Remove current user from watchers list
            ticketWatchers.value = ticketWatchers.value.filter(w => w.id !== props.ticket.reporter.id);
            // Refresh to be sure
            const watchersResponse = await axios.get(route('tickets.watchers.index', props.ticket.id));
            ticketWatchers.value = watchersResponse.data.watchers;
        }
    } catch (error) {
        console.error('Failed to toggle watch:', error);
    } finally {
        togglingWatch.value = false;
    }
};

const addWatcher = async (user: User) => {
    try {
        await axios.post(route('tickets.watchers.store', props.ticket.id), {
            user_id: user.id,
        });
        if (!ticketWatchers.value.find(w => w.id === user.id)) {
            ticketWatchers.value.push(user);
        }
    } catch (error) {
        console.error('Failed to add watcher:', error);
    }
};

const removeWatcher = async (userId: number) => {
    try {
        await axios.delete(route('tickets.watchers.destroy', { ticket: props.ticket.id, userId }));
        ticketWatchers.value = ticketWatchers.value.filter(w => w.id !== userId);
    } catch (error) {
        console.error('Failed to remove watcher:', error);
    }
};

const nonWatchingUsers = computed(() => {
    const watcherIds = ticketWatchers.value.map(w => w.id);
    return (props.teamUsers || []).filter(u => !watcherIds.includes(u.id));
});

// Time tracking state
const timeEntryList = ref<TimeEntry[]>(props.timeEntries || []);
const totalTime = ref(props.formattedTotalTime);
const showTimeModal = ref(false);
const showTimeEntries = ref(false);
const isTimerRunning = ref(timeEntryList.value.some(e => e.is_running));
const runningEntry = ref<TimeEntry | null>(timeEntryList.value.find(e => e.is_running) || null);
const newTimeEntry = ref({
    minutes: 30,
    description: '',
    date: new Date().toISOString().split('T')[0],
});
const savingTime = ref(false);

// Timer display
const timerDisplay = ref('0:00');
let timerInterval: number | null = null;

const updateTimerDisplay = () => {
    if (runningEntry.value && runningEntry.value.started_at) {
        const startedAt = new Date(runningEntry.value.started_at);
        const now = new Date();
        const diffMs = now.getTime() - startedAt.getTime();
        const diffMinutes = Math.floor(diffMs / 60000);
        const hours = Math.floor(diffMinutes / 60);
        const mins = diffMinutes % 60;
        const secs = Math.floor((diffMs % 60000) / 1000);

        if (hours > 0) {
            timerDisplay.value = `${hours}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        } else {
            timerDisplay.value = `${mins}:${String(secs).padStart(2, '0')}`;
        }
    }
};

const startTimer = async () => {
    savingTime.value = true;
    try {
        const response = await axios.post(route('time-entries.start', props.ticket.id));
        const entry = response.data.entry;
        timeEntryList.value.unshift(entry);
        runningEntry.value = entry;
        isTimerRunning.value = true;

        // Start display update
        timerInterval = window.setInterval(updateTimerDisplay, 1000);
        updateTimerDisplay();
    } catch (error) {
        console.error('Failed to start timer:', error);
    } finally {
        savingTime.value = false;
    }
};

const stopTimer = async () => {
    if (!runningEntry.value) return;

    savingTime.value = true;
    try {
        const response = await axios.post(route('time-entries.stop', {
            ticket: props.ticket.id,
            timeEntry: runningEntry.value.id,
        }));

        // Update the entry in the list
        const index = timeEntryList.value.findIndex(e => e.id === runningEntry.value!.id);
        if (index !== -1) {
            timeEntryList.value[index] = response.data.entry;
        }

        totalTime.value = response.data.total_time;
        runningEntry.value = null;
        isTimerRunning.value = false;
        timerDisplay.value = '0:00';

        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
    } catch (error) {
        console.error('Failed to stop timer:', error);
    } finally {
        savingTime.value = false;
    }
};

const logTime = async () => {
    savingTime.value = true;
    try {
        const response = await axios.post(route('time-entries.store', props.ticket.id), {
            minutes: newTimeEntry.value.minutes,
            description: newTimeEntry.value.description || null,
            date: newTimeEntry.value.date,
        });

        timeEntryList.value.unshift(response.data.entry);
        totalTime.value = response.data.total_time;
        showTimeModal.value = false;
        newTimeEntry.value = {
            minutes: 30,
            description: '',
            date: new Date().toISOString().split('T')[0],
        };
    } catch (error) {
        console.error('Failed to log time:', error);
    } finally {
        savingTime.value = false;
    }
};

const deleteTimeEntry = async (entryId: number) => {
    try {
        const response = await axios.delete(route('time-entries.destroy', {
            ticket: props.ticket.id,
            timeEntry: entryId,
        }));
        timeEntryList.value = timeEntryList.value.filter(e => e.id !== entryId);
        totalTime.value = response.data.total_time;
    } catch (error) {
        console.error('Failed to delete time entry:', error);
    }
};

const formatMinutesInput = (minutes: number): string => {
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0) {
        return `${hours}h ${mins}m`;
    }
    return `${mins}m`;
};

// Start timer display if there's a running entry
if (runningEntry.value) {
    timerInterval = window.setInterval(updateTimerDisplay, 1000);
    updateTimerDisplay();
}

const availableLabels = computed(() => {
    const ticketLabelIds = ticketLabels.value.map(l => l.id);
    return props.projectLabels.filter(l => !ticketLabelIds.includes(l.id));
});

const toggleLabel = async (label: Label) => {
    const currentIds = ticketLabels.value.map(l => l.id);
    let newIds: number[];

    if (currentIds.includes(label.id)) {
        newIds = currentIds.filter(id => id !== label.id);
        ticketLabels.value = ticketLabels.value.filter(l => l.id !== label.id);
    } else {
        newIds = [...currentIds, label.id];
        ticketLabels.value = [...ticketLabels.value, label];
    }

    savingLabels.value = true;
    try {
        await axios.post(route('tickets.labels.attach', props.ticket.id), {
            label_ids: newIds,
        });
    } catch (error) {
        console.error('Failed to update labels:', error);
        // Revert on error
        router.reload({ only: ['ticket'] });
    } finally {
        savingLabels.value = false;
    }
};

const isLabelSelected = (labelId: number) => {
    return ticketLabels.value.some(l => l.id === labelId);
};

const showActivityLog = ref(false);

const commentForm = useForm({
    body: '',
});

// Mention autocomplete state
const showMentionDropdown = ref(false);
const mentionQuery = ref('');
const mentionStartIndex = ref(-1);
const selectedMentionIndex = ref(0);
const commentTextarea = ref<HTMLTextAreaElement | null>(null);

const filteredMentionUsers = computed(() => {
    if (!mentionQuery.value) return props.teamUsers || [];
    const query = mentionQuery.value.toLowerCase();
    return (props.teamUsers || []).filter(user =>
        user.name.toLowerCase().includes(query) ||
        user.email.toLowerCase().includes(query)
    );
});

const handleCommentInput = (event: Event) => {
    const textarea = event.target as HTMLTextAreaElement;
    const value = textarea.value;
    const cursorPos = textarea.selectionStart;

    // Find if we're in a mention context
    const textBeforeCursor = value.substring(0, cursorPos);
    const atIndex = textBeforeCursor.lastIndexOf('@');

    if (atIndex !== -1) {
        const textAfterAt = textBeforeCursor.substring(atIndex + 1);
        // Check if there's no space after @ (still typing the mention)
        if (!textAfterAt.includes(' ') && !textAfterAt.includes('\n')) {
            mentionQuery.value = textAfterAt;
            mentionStartIndex.value = atIndex;
            showMentionDropdown.value = true;
            selectedMentionIndex.value = 0;
            return;
        }
    }

    showMentionDropdown.value = false;
    mentionQuery.value = '';
    mentionStartIndex.value = -1;
};

const handleCommentKeydown = (event: KeyboardEvent) => {
    if (!showMentionDropdown.value) return;

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        selectedMentionIndex.value = Math.min(
            selectedMentionIndex.value + 1,
            filteredMentionUsers.value.length - 1
        );
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        selectedMentionIndex.value = Math.max(selectedMentionIndex.value - 1, 0);
    } else if (event.key === 'Enter' && filteredMentionUsers.value.length > 0) {
        event.preventDefault();
        insertMention(filteredMentionUsers.value[selectedMentionIndex.value]);
    } else if (event.key === 'Escape') {
        showMentionDropdown.value = false;
    }
};

const insertMention = (user: User) => {
    const textarea = commentTextarea.value;
    if (!textarea) return;

    const value = commentForm.body;
    const beforeMention = value.substring(0, mentionStartIndex.value);
    const afterMention = value.substring(textarea.selectionStart);

    // Create mention text using name without spaces
    const mentionText = `@${user.name.replace(/\s+/g, '')} `;
    commentForm.body = beforeMention + mentionText + afterMention;

    showMentionDropdown.value = false;
    mentionQuery.value = '';
    mentionStartIndex.value = -1;

    // Move cursor after the mention
    nextTick(() => {
        if (textarea) {
            const newCursorPos = beforeMention.length + mentionText.length;
            textarea.setSelectionRange(newCursorPos, newCursorPos);
            textarea.focus();
        }
    });
};

// Format comment body with styled @mentions
const formatCommentBody = (body: string): string => {
    if (!body) return '';

    // Replace @mentions with styled spans
    const mentionRegex = /@(\w+(?:[.-]\w+)*)/g;
    return body.replace(mentionRegex, (match, username) => {
        // Check if this matches a team user
        const user = (props.teamUsers || []).find(u =>
            u.name.replace(/\s+/g, '').toLowerCase() === username.toLowerCase() ||
            u.name.toLowerCase() === username.replace(/[._-]/g, ' ').toLowerCase()
        );

        if (user) {
            return `<span class="mention-tag">@${user.name}</span>`;
        }
        return match;
    });
};

const submitComment = () => {
    showMentionDropdown.value = false;
    commentForm.post(route('comments.store', props.ticket.id), {
        preserveScroll: true,
        onSuccess: () => {
            commentForm.reset();
        },
    });
};

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'text-dark-accent-magenta border-dark-accent-magenta';
        case 'story':
            return 'text-dark-accent-cyan border-dark-accent-cyan';
        case 'task':
            return 'text-dark-accent-yellow border-dark-accent-yellow';
        case 'bug':
            return 'text-dark-status-error border-dark-status-error';
        default:
            return 'text-dark-text-secondary border-dark-border-subtle';
    }
};

const getPriorityColor = (priority: string) => {
    switch (priority) {
        case 'urgent':
            return 'bg-dark-status-error/10 text-dark-status-error';
        case 'high':
            return 'bg-dark-accent-magenta/10 text-dark-accent-magenta';
        case 'medium':
            return 'bg-dark-accent-yellow/10 text-dark-accent-yellow';
        case 'low':
            return 'bg-dark-text-secondary/10 text-dark-text-secondary';
        default:
            return 'bg-dark-bg-elevated text-dark-text-secondary';
    }
};

const getStatusColor = (status: string) => {
    switch (status) {
        case 'done':
            return 'bg-dark-status-success/10 text-dark-status-success';
        case 'in_progress':
            return 'bg-dark-accent-cyan/10 text-dark-accent-cyan';
        case 'blocked':
            return 'bg-dark-status-error/10 text-dark-status-error';
        default:
            return 'bg-dark-bg-elevated text-dark-text-secondary';
    }
};

const formatStatus = (status: string) => {
    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const formatRelativeTime = (date: string) => {
    const now = new Date();
    const then = new Date(date);
    const diffMs = now.getTime() - then.getTime();
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    if (diffDays < 7) return `${diffDays}d ago`;
    return formatDate(date);
};
</script>

<template>
    <Head :title="ticket.display_id" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link
                    :href="route('tickets.index', { project_id: ticket.project.id })"
                    class="text-dark-text-secondary hover:text-dark-accent-cyan transition-colors"
                >
                    ← Back
                </Link>
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <div class="w-2 h-2 bg-dark-accent-cyan rounded-full animate-pulse"></div>
                        <div class="absolute inset-0 w-2 h-2 bg-dark-accent-cyan rounded-full animate-ping"></div>
                    </div>
                    <h2 class="text-xl font-semibold leading-tight text-dark-text-primary">
                        {{ ticket.display_id }}
                    </h2>
                </div>
            </div>
        </template>

        <template #header-actions>
            <Link
                :href="route('tickets.edit', ticket.id)"
                class="flex items-center gap-2 px-4 py-2 bg-dark-accent-cyan text-dark-bg rounded-lg font-medium hover:bg-dark-accent-cyan/90 transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit Ticket
            </Link>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-5xl sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Main Content -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Title and Badges -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <div class="flex items-center gap-3 mb-4">
                                <span
                                    :class="getTypeColor(ticket.type)"
                                    class="px-2 py-1 text-xs font-semibold border rounded uppercase"
                                >
                                    {{ ticket.type }}
                                </span>
                                <span
                                    :class="getPriorityColor(ticket.priority)"
                                    class="px-2 py-1 text-xs font-semibold rounded uppercase"
                                >
                                    {{ ticket.priority }}
                                </span>
                                <span
                                    :class="getStatusColor(ticket.status)"
                                    class="px-2 py-1 text-xs font-semibold rounded"
                                >
                                    {{ formatStatus(ticket.status) }}
                                </span>
                            </div>

                            <h1 class="text-2xl font-bold text-dark-text-primary mb-4">
                                {{ ticket.title }}
                            </h1>

                            <div class="prose prose-invert max-w-none">
                                <div class="text-dark-text-secondary whitespace-pre-wrap">
                                    {{ ticket.description || 'No description provided.' }}
                                </div>
                            </div>
                        </div>

                        <!-- Parent Ticket -->
                        <div v-if="ticket.parent" class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <h3 class="text-sm font-semibold text-dark-text-primary mb-3 uppercase tracking-wide">
                                Parent Ticket
                            </h3>
                            <Link
                                :href="route('tickets.show', ticket.parent.id)"
                                class="flex items-center gap-3 p-3 bg-dark-bg-elevated rounded-xl hover:border hover:border-dark-accent-cyan/30 transition-all group"
                            >
                                <span
                                    :class="getTypeColor(ticket.parent.type)"
                                    class="px-2 py-0.5 text-xs font-semibold border rounded uppercase"
                                >
                                    {{ ticket.parent.type }}
                                </span>
                                <span class="text-sm font-mono text-dark-accent-cyan">
                                    {{ ticket.parent.display_id }}
                                </span>
                                <span class="text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors">
                                    {{ ticket.parent.title }}
                                </span>
                            </Link>
                        </div>

                        <!-- Child Tickets -->
                        <div v-if="ticket.children.length > 0" class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <h3 class="text-sm font-semibold text-dark-text-primary mb-3 uppercase tracking-wide">
                                Child Tickets ({{ ticket.children.length }})
                            </h3>
                            <div class="space-y-2">
                                <Link
                                    v-for="child in ticket.children"
                                    :key="child.id"
                                    :href="route('tickets.show', child.id)"
                                    class="flex items-center gap-3 p-3 bg-dark-bg-elevated rounded-xl hover:border hover:border-dark-accent-cyan/30 transition-all group"
                                >
                                    <span
                                        :class="getTypeColor(child.type)"
                                        class="px-2 py-0.5 text-xs font-semibold border rounded uppercase"
                                    >
                                        {{ child.type }}
                                    </span>
                                    <span class="text-sm font-mono text-dark-accent-cyan">
                                        {{ child.display_id }}
                                    </span>
                                    <span class="text-dark-text-primary group-hover:text-dark-accent-cyan transition-colors flex-1">
                                        {{ child.title }}
                                    </span>
                                    <span
                                        :class="getStatusColor(child.status)"
                                        class="px-2 py-0.5 text-xs font-semibold rounded"
                                    >
                                        {{ formatStatus(child.status) }}
                                    </span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <!-- Labels -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold text-dark-text-primary uppercase tracking-wide">
                                    Labels
                                </h3>
                                <button
                                    @click="showLabelSelector = !showLabelSelector"
                                    class="text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                                >
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Current labels -->
                            <div v-if="ticketLabels.length > 0" class="flex flex-wrap gap-2 mb-3">
                                <span
                                    v-for="label in ticketLabels"
                                    :key="label.id"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full"
                                    :style="{ backgroundColor: label.color + '20', color: label.color, border: '1px solid ' + label.color + '40' }"
                                >
                                    <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: label.color }"></span>
                                    {{ label.name }}
                                    <button
                                        @click="toggleLabel(label)"
                                        class="ml-0.5 hover:opacity-70 transition-opacity"
                                        :disabled="savingLabels"
                                    >
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </span>
                            </div>
                            <div v-else class="text-sm text-dark-text-muted mb-3">
                                No labels assigned
                            </div>

                            <!-- Label selector dropdown -->
                            <div v-if="showLabelSelector" class="border-t border-dark-border-subtle pt-3 mt-3">
                                <div v-if="projectLabels.length === 0" class="text-sm text-dark-text-muted text-center py-2">
                                    No labels in this project yet
                                </div>
                                <div v-else class="space-y-1 max-h-48 overflow-y-auto">
                                    <button
                                        v-for="label in projectLabels"
                                        :key="label.id"
                                        @click="toggleLabel(label)"
                                        :disabled="savingLabels"
                                        class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-dark-bg-elevated transition-colors text-left"
                                    >
                                        <span
                                            class="w-3 h-3 rounded-full flex-shrink-0"
                                            :style="{ backgroundColor: label.color }"
                                        ></span>
                                        <span class="text-sm text-dark-text-primary flex-1">{{ label.name }}</span>
                                        <svg
                                            v-if="isLabelSelected(label.id)"
                                            class="w-4 h-4 text-dark-accent-cyan"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Watchers -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold text-dark-text-primary uppercase tracking-wide">
                                    Watchers ({{ ticketWatchers.length }})
                                </h3>
                                <div class="flex items-center gap-2">
                                    <button
                                        @click="toggleWatch"
                                        :disabled="togglingWatch"
                                        :class="[
                                            'flex items-center gap-1.5 px-2 py-1 text-xs font-medium rounded-lg transition-all',
                                            isWatching
                                                ? 'bg-dark-accent-cyan text-dark-bg hover:bg-dark-accent-cyan/80'
                                                : 'bg-dark-bg-elevated text-dark-text-secondary hover:bg-dark-bg-elevated/80 border border-dark-border-subtle'
                                        ]"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path v-if="isWatching" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path v-if="isWatching" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                        {{ isWatching ? 'Watching' : 'Watch' }}
                                    </button>
                                    <button
                                        @click="showWatcherSelector = !showWatcherSelector"
                                        class="text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                                    >
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Current watchers -->
                            <div v-if="ticketWatchers.length > 0" class="flex flex-wrap gap-2 mb-3">
                                <div
                                    v-for="watcher in ticketWatchers"
                                    :key="watcher.id"
                                    class="group flex items-center gap-2 px-2 py-1 bg-dark-bg-elevated rounded-lg border border-dark-border-subtle"
                                >
                                    <div class="w-6 h-6 rounded-full bg-dark-accent-cyan/20 flex items-center justify-center text-xs font-medium text-dark-accent-cyan">
                                        {{ watcher.name.charAt(0).toUpperCase() }}
                                    </div>
                                    <span class="text-sm text-dark-text-primary">{{ watcher.name }}</span>
                                    <button
                                        @click="removeWatcher(watcher.id)"
                                        class="opacity-0 group-hover:opacity-100 ml-1 text-dark-text-muted hover:text-dark-status-danger transition-all"
                                    >
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div v-else class="text-sm text-dark-text-muted mb-3">
                                No watchers yet
                            </div>

                            <!-- Add watcher selector -->
                            <div v-if="showWatcherSelector && nonWatchingUsers.length > 0" class="border-t border-dark-border-subtle pt-3 mt-3">
                                <div class="text-xs text-dark-text-muted mb-2">Add team member:</div>
                                <div class="space-y-1 max-h-48 overflow-y-auto">
                                    <button
                                        v-for="user in nonWatchingUsers"
                                        :key="user.id"
                                        @click="addWatcher(user)"
                                        class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-dark-bg-elevated transition-colors text-left"
                                    >
                                        <div class="w-6 h-6 rounded-full bg-dark-accent-cyan/20 flex items-center justify-center text-xs font-medium text-dark-accent-cyan">
                                            {{ user.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <span class="text-sm text-dark-text-primary flex-1">{{ user.name }}</span>
                                    </button>
                                </div>
                            </div>
                            <div v-else-if="showWatcherSelector" class="border-t border-dark-border-subtle pt-3 mt-3 text-sm text-dark-text-muted text-center">
                                All team members are watching
                            </div>
                        </div>

                        <!-- Time Tracking -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-yellow/30 transition-colors">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold text-dark-text-primary uppercase tracking-wide flex items-center gap-2">
                                    <svg class="w-4 h-4 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Time Tracking
                                </h3>
                            </div>

                            <!-- Total Time -->
                            <div class="mb-4 p-3 bg-dark-bg-elevated rounded-xl border border-dark-border-subtle">
                                <div class="text-xs text-dark-text-muted mb-1">Total Logged</div>
                                <div class="text-2xl font-bold text-dark-accent-yellow font-mono">
                                    {{ totalTime || '0m' }}
                                </div>
                                <div v-if="ticket.estimate" class="text-xs text-dark-text-muted mt-1">
                                    Estimate: {{ ticket.estimate }}h
                                </div>
                            </div>

                            <!-- Timer Controls -->
                            <div class="flex gap-2 mb-4">
                                <button
                                    v-if="!isTimerRunning"
                                    @click="startTimer"
                                    :disabled="savingTime"
                                    class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-dark-accent-cyan text-dark-bg font-medium rounded-lg hover:bg-dark-accent-cyan/90 transition-colors disabled:opacity-50"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Start Timer
                                </button>
                                <button
                                    v-else
                                    @click="stopTimer"
                                    :disabled="savingTime"
                                    class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-dark-status-danger text-white font-medium rounded-lg hover:bg-dark-status-danger/90 transition-colors disabled:opacity-50"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                    </svg>
                                    {{ timerDisplay }}
                                </button>
                                <button
                                    @click="showTimeModal = true"
                                    class="px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle text-dark-text-secondary rounded-lg hover:border-dark-accent-yellow/50 hover:text-dark-accent-yellow transition-colors"
                                    title="Log time manually"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Recent Time Entries -->
                            <button
                                v-if="timeEntryList.length > 0"
                                @click="showTimeEntries = !showTimeEntries"
                                class="w-full flex items-center justify-between text-sm text-dark-text-muted hover:text-dark-text-primary transition-colors"
                            >
                                <span>{{ timeEntryList.length }} time {{ timeEntryList.length === 1 ? 'entry' : 'entries' }}</span>
                                <svg
                                    class="w-4 h-4 transition-transform"
                                    :class="{ 'rotate-180': showTimeEntries }"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div v-if="showTimeEntries && timeEntryList.length > 0" class="mt-3 space-y-2 max-h-48 overflow-y-auto">
                                <div
                                    v-for="entry in timeEntryList"
                                    :key="entry.id"
                                    class="group flex items-center justify-between p-2 bg-dark-bg-elevated rounded-lg border border-dark-border-subtle"
                                >
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-mono text-dark-accent-yellow">
                                                {{ entry.is_running ? timerDisplay : entry.formatted_duration }}
                                            </span>
                                            <span v-if="entry.is_running" class="px-1.5 py-0.5 text-[10px] font-semibold bg-dark-status-danger/20 text-dark-status-danger rounded animate-pulse">
                                                RUNNING
                                            </span>
                                        </div>
                                        <div class="text-xs text-dark-text-muted truncate">
                                            {{ entry.user.name }} - {{ entry.date }}
                                        </div>
                                        <div v-if="entry.description" class="text-xs text-dark-text-secondary truncate mt-0.5">
                                            {{ entry.description }}
                                        </div>
                                    </div>
                                    <button
                                        v-if="!entry.is_running"
                                        @click="deleteTimeEntry(entry.id)"
                                        class="opacity-0 group-hover:opacity-100 p-1 text-dark-text-muted hover:text-dark-status-danger transition-all"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div v-else-if="timeEntryList.length === 0" class="text-sm text-dark-text-muted text-center">
                                No time logged yet
                            </div>
                        </div>

                        <!-- Details -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <h3 class="text-sm font-semibold text-dark-text-primary mb-4 uppercase tracking-wide">
                                Details
                            </h3>
                            <div class="space-y-4">
                                <!-- Project -->
                                <div>
                                    <div class="text-xs text-dark-text-muted mb-1">Project</div>
                                    <Link
                                        :href="route('projects.show', ticket.project.id)"
                                        class="text-sm text-dark-accent-cyan hover:underline"
                                    >
                                        {{ ticket.project.key }} - {{ ticket.project.name }}
                                    </Link>
                                </div>

                                <!-- Assignee -->
                                <div>
                                    <div class="text-xs text-dark-text-muted mb-1">Assignee</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ ticket.assignee?.name || 'Unassigned' }}
                                    </div>
                                </div>

                                <!-- Reporter -->
                                <div>
                                    <div class="text-xs text-dark-text-muted mb-1">Reporter</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ ticket.reporter.name }}
                                    </div>
                                </div>

                                <!-- Estimate -->
                                <div v-if="ticket.estimate">
                                    <div class="text-xs text-dark-text-muted mb-1">Estimate</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ ticket.estimate }} hours
                                    </div>
                                </div>

                                <!-- Due Date -->
                                <div v-if="ticket.due_date">
                                    <div class="text-xs text-dark-text-muted mb-1">Due Date</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ formatDate(ticket.due_date) }}
                                    </div>
                                </div>

                                <!-- Created -->
                                <div>
                                    <div class="text-xs text-dark-text-muted mb-1">Created</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ formatDate(ticket.created_at) }}
                                    </div>
                                </div>

                                <!-- Updated -->
                                <div>
                                    <div class="text-xs text-dark-text-muted mb-1">Last Updated</div>
                                    <div class="text-sm text-dark-text-primary">
                                        {{ formatDate(ticket.updated_at) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <h3 class="text-sm font-semibold text-dark-text-primary mb-4 uppercase tracking-wide">
                                Actions
                            </h3>
                            <div class="space-y-2">
                                <Link
                                    :href="route('tickets.edit', ticket.id)"
                                    class="block w-full px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:bg-dark-accent-cyan/90 transition-colors text-center"
                                >
                                    Edit Ticket
                                </Link>
                                <Link
                                    :href="route('tickets.destroy', ticket.id)"
                                    method="delete"
                                    as="button"
                                    class="block w-full px-4 py-2 text-white bg-dark-status-danger font-semibold rounded-xl hover:opacity-90 transition-all text-center border-0"
                                    preserve-scroll
                                >
                                    Delete Ticket
                                </Link>
                            </div>
                        </div>

                        <!-- Activity Toggle -->
                        <div class="bg-dark-bg-surface/50 backdrop-blur-sm p-4 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                            <button
                                @click="showActivityLog = !showActivityLog"
                                class="w-full flex items-center justify-between text-dark-text-primary hover:text-dark-accent-cyan transition-colors"
                            >
                                <span class="font-semibold">Activity Log ({{ ticket.activity_logs?.length || 0 }})</span>
                                <span>{{ showActivityLog ? '▼' : '▶' }}</span>
                            </button>

                            <div v-if="showActivityLog" class="mt-4 space-y-3">
                                <div
                                    v-for="log in ticket.activity_logs"
                                    :key="log.id"
                                    class="flex gap-3 text-sm"
                                >
                                    <div class="w-2 h-2 rounded-full bg-dark-accent-cyan mt-1.5 flex-shrink-0"></div>
                                    <div class="flex-1">
                                        <p class="text-dark-text-secondary">
                                            <span class="text-dark-text-primary font-medium">{{ log.user?.name || 'System' }}</span>
                                            {{ log.action }}
                                        </p>
                                        <p class="text-dark-text-muted text-xs">{{ formatRelativeTime(log.created_at) }}</p>
                                    </div>
                                </div>
                                <div v-if="!ticket.activity_logs || ticket.activity_logs.length === 0" class="text-center text-dark-text-muted text-sm py-4">
                                    No activity yet
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Comments Section (Full Width Below) -->
                <div class="mt-6 bg-dark-bg-surface/50 backdrop-blur-sm p-6 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors">
                    <h3 class="text-lg font-semibold text-dark-text-primary mb-4">
                        Comments ({{ ticket.comments?.length || 0 }})
                    </h3>

                    <!-- Comment List -->
                    <div class="space-y-4 mb-6">
                        <div
                            v-for="comment in ticket.comments"
                            :key="comment.id"
                            class="bg-dark-bg-elevated p-4 rounded-xl border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-colors"
                        >
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <span class="font-semibold text-dark-text-primary">{{ comment.user.name }}</span>
                                    <span class="text-dark-text-muted text-sm ml-2">{{ formatRelativeTime(comment.created_at) }}</span>
                                </div>
                            </div>
                            <div
                                class="text-dark-text-secondary whitespace-pre-wrap comment-body"
                                v-html="formatCommentBody(comment.body)"
                            ></div>
                        </div>
                        <div v-if="!ticket.comments || ticket.comments.length === 0" class="text-center text-dark-text-muted py-8">
                            No comments yet. Be the first to comment!
                        </div>
                    </div>

                    <!-- Add Comment Form -->
                    <form @submit.prevent="submitComment" class="border-t border-dark-border-subtle pt-4">
                        <div class="relative">
                            <textarea
                                ref="commentTextarea"
                                v-model="commentForm.body"
                                @input="handleCommentInput"
                                @keydown="handleCommentKeydown"
                                rows="4"
                                placeholder="Add a comment... Use @ to mention someone"
                                class="w-full px-3 py-2 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-cyan resize-none"
                                :class="{ 'border-dark-status-error': commentForm.errors.body }"
                            ></textarea>

                            <!-- Mention Autocomplete Dropdown -->
                            <Transition
                                enter-active-class="transition ease-out duration-100"
                                enter-from-class="opacity-0 scale-95"
                                enter-to-class="opacity-100 scale-100"
                                leave-active-class="transition ease-in duration-75"
                                leave-from-class="opacity-100 scale-100"
                                leave-to-class="opacity-0 scale-95"
                            >
                                <div
                                    v-if="showMentionDropdown && filteredMentionUsers.length > 0"
                                    class="absolute left-0 right-0 bottom-full mb-1 bg-dark-bg-surface border border-dark-border-subtle rounded-xl shadow-xl overflow-hidden z-20"
                                >
                                    <div class="px-3 py-2 text-xs text-dark-text-muted border-b border-dark-border-subtle bg-dark-bg-elevated/50">
                                        Mention a team member
                                    </div>
                                    <div class="max-h-48 overflow-y-auto">
                                        <button
                                            v-for="(user, index) in filteredMentionUsers"
                                            :key="user.id"
                                            type="button"
                                            @click="insertMention(user)"
                                            @mouseenter="selectedMentionIndex = index"
                                            :class="[
                                                'w-full flex items-center gap-3 px-3 py-2 text-left transition-colors',
                                                index === selectedMentionIndex
                                                    ? 'bg-dark-accent-cyan/10 text-dark-accent-cyan'
                                                    : 'text-dark-text-primary hover:bg-dark-bg-elevated'
                                            ]"
                                        >
                                            <div class="w-8 h-8 rounded-full bg-dark-accent-cyan/20 flex items-center justify-center text-sm font-medium text-dark-accent-cyan flex-shrink-0">
                                                {{ user.name.charAt(0).toUpperCase() }}
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="font-medium truncate">{{ user.name }}</div>
                                                <div class="text-xs text-dark-text-muted truncate">{{ user.email }}</div>
                                            </div>
                                        </button>
                                    </div>
                                    <div class="px-3 py-1.5 text-[10px] text-dark-text-muted border-t border-dark-border-subtle bg-dark-bg-elevated/50">
                                        <span class="inline-flex items-center gap-1">
                                            <kbd class="px-1 py-0.5 bg-dark-bg-elevated rounded text-dark-text-secondary">↑</kbd>
                                            <kbd class="px-1 py-0.5 bg-dark-bg-elevated rounded text-dark-text-secondary">↓</kbd>
                                            to navigate
                                        </span>
                                        <span class="inline-flex items-center gap-1 ml-2">
                                            <kbd class="px-1 py-0.5 bg-dark-bg-elevated rounded text-dark-text-secondary">Enter</kbd>
                                            to select
                                        </span>
                                        <span class="inline-flex items-center gap-1 ml-2">
                                            <kbd class="px-1 py-0.5 bg-dark-bg-elevated rounded text-dark-text-secondary">Esc</kbd>
                                            to dismiss
                                        </span>
                                    </div>
                                </div>
                            </Transition>
                        </div>
                        <p v-if="commentForm.errors.body" class="mt-1 text-xs text-dark-status-error">
                            {{ commentForm.errors.body }}
                        </p>
                        <div class="flex items-center justify-between mt-3">
                            <p class="text-xs text-dark-text-muted">
                                Type <span class="font-mono bg-dark-bg-elevated px-1 rounded">@</span> to mention team members
                            </p>
                            <button
                                type="submit"
                                :disabled="commentForm.processing || !commentForm.body"
                                class="px-4 py-2 bg-dark-accent-cyan text-dark-bg font-semibold rounded-xl hover:bg-dark-accent-cyan/90 transition-colors disabled:opacity-50"
                            >
                                {{ commentForm.processing ? 'Adding...' : 'Add Comment' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Log Time Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showTimeModal"
                    class="fixed inset-0 z-50 flex items-center justify-center"
                >
                    <div
                        class="absolute inset-0 bg-dark-bg/80 backdrop-blur-sm"
                        @click="showTimeModal = false"
                    ></div>

                    <div class="relative bg-dark-bg-surface border border-dark-border-subtle rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                        <div class="flex items-center justify-between px-6 py-4 border-b border-dark-border-subtle">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-dark-accent-yellow/10 rounded-lg">
                                    <svg class="w-5 h-5 text-dark-accent-yellow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-dark-text-primary">Log Time</h3>
                            </div>
                            <button
                                @click="showTimeModal = false"
                                class="p-1 text-dark-text-muted hover:text-dark-text-primary transition-colors rounded-lg hover:bg-dark-bg-elevated"
                            >
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            <!-- Duration Input -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Duration (minutes)
                                </label>
                                <div class="flex items-center gap-2">
                                    <input
                                        v-model.number="newTimeEntry.minutes"
                                        type="number"
                                        min="1"
                                        class="flex-1 px-4 py-2.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-yellow transition-colors"
                                    />
                                    <span class="text-sm text-dark-text-muted">
                                        = {{ formatMinutesInput(newTimeEntry.minutes) }}
                                    </span>
                                </div>
                                <!-- Quick time buttons -->
                                <div class="flex gap-2 mt-2">
                                    <button
                                        v-for="mins in [15, 30, 60, 120, 240]"
                                        :key="mins"
                                        type="button"
                                        @click="newTimeEntry.minutes = mins"
                                        :class="[
                                            'px-2 py-1 text-xs font-medium rounded-lg transition-colors',
                                            newTimeEntry.minutes === mins
                                                ? 'bg-dark-accent-yellow text-dark-bg'
                                                : 'bg-dark-bg-elevated text-dark-text-secondary hover:bg-dark-bg-elevated/80'
                                        ]"
                                    >
                                        {{ formatMinutesInput(mins) }}
                                    </button>
                                </div>
                            </div>

                            <!-- Date Input -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Date
                                </label>
                                <input
                                    v-model="newTimeEntry.date"
                                    type="date"
                                    class="w-full px-4 py-2.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary focus:outline-none focus:border-dark-accent-yellow transition-colors"
                                />
                            </div>

                            <!-- Description Input -->
                            <div>
                                <label class="block text-sm font-medium text-dark-text-secondary mb-2">
                                    Description (optional)
                                </label>
                                <textarea
                                    v-model="newTimeEntry.description"
                                    rows="2"
                                    placeholder="What did you work on?"
                                    class="w-full px-4 py-2.5 bg-dark-bg-elevated border border-dark-border-subtle rounded-xl text-dark-text-primary placeholder-dark-text-muted focus:outline-none focus:border-dark-accent-yellow resize-none transition-colors"
                                ></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 px-6 py-4 bg-dark-bg-elevated/50 border-t border-dark-border-subtle">
                            <button
                                @click="showTimeModal = false"
                                class="px-4 py-2 text-sm font-medium text-dark-text-secondary hover:text-dark-text-primary transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                @click="logTime"
                                :disabled="savingTime || newTimeEntry.minutes < 1"
                                :class="[
                                    'px-4 py-2 text-sm font-semibold rounded-xl transition-all flex items-center gap-2',
                                    newTimeEntry.minutes >= 1 && !savingTime
                                        ? 'bg-dark-accent-yellow text-dark-bg hover:bg-dark-accent-yellow/90'
                                        : 'bg-dark-bg-elevated text-dark-text-muted cursor-not-allowed'
                                ]"
                            >
                                <svg v-if="savingTime" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ savingTime ? 'Logging...' : 'Log Time' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
