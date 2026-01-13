<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps<{
    show: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const searchQuery = ref('');
const searchResults = ref<any>({ tickets: [], projects: [] });
const selectedIndex = ref(0);
const isSearching = ref(false);

let debounceTimeout: ReturnType<typeof setTimeout> | null = null;

// All results flattened for keyboard navigation
const allResults = computed(() => {
    const results: any[] = [];

    if (searchResults.value.tickets?.length > 0) {
        results.push({ type: 'header', label: 'Tickets' });
        searchResults.value.tickets.forEach((ticket: any) => {
            results.push({ type: 'ticket', data: ticket });
        });
    }

    if (searchResults.value.projects?.length > 0) {
        results.push({ type: 'header', label: 'Projects' });
        searchResults.value.projects.forEach((project: any) => {
            results.push({ type: 'project', data: project });
        });
    }

    return results;
});

// Watch search query and debounce API calls
watch(searchQuery, (newQuery) => {
    if (debounceTimeout) {
        clearTimeout(debounceTimeout);
    }

    if (newQuery.length < 2) {
        searchResults.value = { tickets: [], projects: [] };
        return;
    }

    isSearching.value = true;
    debounceTimeout = setTimeout(async () => {
        try {
            const response = await axios.get('/search', {
                params: { q: newQuery }
            });
            searchResults.value = response.data;
            selectedIndex.value = 0;
        } catch (error) {
            console.error('Search failed:', error);
        } finally {
            isSearching.value = false;
        }
    }, 300);
});

// Handle keyboard navigation
const handleKeyDown = (e: KeyboardEvent) => {
    const selectableResults = allResults.value.filter((r: any) => r.type !== 'header');

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        const currentSelectable = selectableResults.findIndex((r: any, i: number) =>
            allResults.value.indexOf(r) === selectedIndex.value
        );
        if (currentSelectable < selectableResults.length - 1) {
            const nextIndex = allResults.value.indexOf(selectableResults[currentSelectable + 1]);
            selectedIndex.value = nextIndex;
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const currentSelectable = selectableResults.findIndex((r: any, i: number) =>
            allResults.value.indexOf(r) === selectedIndex.value
        );
        if (currentSelectable > 0) {
            const prevIndex = allResults.value.indexOf(selectableResults[currentSelectable - 1]);
            selectedIndex.value = prevIndex;
        }
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const selected = allResults.value[selectedIndex.value];
        if (selected && selected.type !== 'header') {
            selectResult(selected);
        }
    } else if (e.key === 'Escape') {
        emit('close');
    }
};

// Select a result
const selectResult = (result: any) => {
    if (result.type === 'ticket') {
        router.visit(`/tickets/${result.data.id}`);
        emit('close');
    } else if (result.type === 'project') {
        router.visit(`/projects/${result.data.id}`);
        emit('close');
    }
};

// Focus input when palette opens
watch(() => props.show, (show) => {
    if (show) {
        setTimeout(() => {
            const input = document.getElementById('command-palette-input');
            input?.focus();
        }, 100);
    } else {
        searchQuery.value = '';
        searchResults.value = { tickets: [], projects: [] };
        selectedIndex.value = 0;
    }
});

const getTypeColor = (type: string) => {
    switch (type) {
        case 'epic':
            return 'text-light-accent-magenta dark:text-dark-accent-magenta';
        case 'story':
            return 'text-light-accent-cyan dark:text-dark-accent-cyan';
        case 'task':
            return 'text-light-status-warning dark:text-dark-status-warning';
        case 'bug':
            return 'text-light-status-danger dark:text-dark-status-danger';
        default:
            return 'text-light-text-muted dark:text-dark-text-muted';
    }
};
</script>

<template>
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
                v-if="show"
                class="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-start justify-center pt-20"
                @click.self="emit('close')"
            >
                <div class="w-full max-w-2xl mx-4">
                    <div class="bg-light-bg-surface dark:bg-dark-bg-surface rounded-lg border-2 border-light-accent-cyan dark:border-dark-accent-cyan shadow-2xl shadow-light-accent-cyan/20 dark:shadow-dark-accent-cyan/20 overflow-hidden">
                        <!-- Search Input -->
                        <div class="p-4 border-b border-light-border-subtle dark:border-dark-border-subtle">
                            <div class="flex items-center gap-3">
                                <span class="text-light-accent-cyan dark:text-dark-accent-cyan text-xl">⌘</span>
                                <input
                                    id="command-palette-input"
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Search tickets, projects..."
                                    class="flex-1 bg-transparent text-light-text-primary dark:text-dark-text-primary text-lg outline-none placeholder-light-text-muted dark:placeholder-dark-text-muted"
                                    @keydown="handleKeyDown"
                                />
                                <span v-if="isSearching" class="text-light-text-muted dark:text-dark-text-muted text-sm">Searching...</span>
                            </div>
                        </div>

                        <!-- Results -->
                        <div class="max-h-96 overflow-y-auto">
                            <div v-if="searchQuery.length < 2" class="p-8 text-center text-light-text-muted dark:text-dark-text-muted">
                                <p class="text-lg mb-2">Start typing to search...</p>
                                <p class="text-sm">Search by ticket ID (FT-123), title, or project name</p>
                            </div>

                            <div v-else-if="allResults.length === 0 && !isSearching" class="p-8 text-center text-light-text-muted dark:text-dark-text-muted">
                                <p class="text-lg">No results found</p>
                                <p class="text-sm">Try a different search term</p>
                            </div>

                            <div v-else class="py-2">
                                <div
                                    v-for="(result, index) in allResults"
                                    :key="index"
                                >
                                    <!-- Header -->
                                    <div
                                        v-if="result.type === 'header'"
                                        class="px-4 py-2 text-xs font-semibold text-light-text-muted dark:text-dark-text-muted uppercase tracking-wider"
                                    >
                                        {{ result.label }}
                                    </div>

                                    <!-- Ticket Result -->
                                    <div
                                        v-else-if="result.type === 'ticket'"
                                        class="px-4 py-3 cursor-pointer transition-colors"
                                        :class="selectedIndex === index
                                            ? 'bg-light-accent-cyan/20 dark:bg-dark-accent-cyan/20 border-l-2 border-light-accent-cyan dark:border-dark-accent-cyan'
                                            : 'hover:bg-light-bg-elevated dark:hover:bg-dark-bg-elevated'"
                                        @click="selectResult(result)"
                                    >
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="text-sm font-mono font-semibold"
                                                :class="getTypeColor(result.data.type)"
                                            >
                                                {{ result.data.display_id }}
                                            </span>
                                            <span class="flex-1 text-light-text-primary dark:text-dark-text-primary">
                                                {{ result.data.title }}
                                            </span>
                                            <span class="text-xs text-light-text-muted dark:text-dark-text-muted">
                                                {{ result.data.project.name }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Project Result -->
                                    <div
                                        v-else-if="result.type === 'project'"
                                        class="px-4 py-3 cursor-pointer transition-colors"
                                        :class="selectedIndex === index
                                            ? 'bg-light-accent-cyan/20 dark:bg-dark-accent-cyan/20 border-l-2 border-light-accent-cyan dark:border-dark-accent-cyan'
                                            : 'hover:bg-light-bg-elevated dark:hover:bg-dark-bg-elevated'"
                                        @click="selectResult(result)"
                                    >
                                        <div class="flex items-center gap-3">
                                            <span class="text-sm font-mono text-light-accent-cyan dark:text-dark-accent-cyan font-semibold">
                                                {{ result.data.key }}
                                            </span>
                                            <span class="flex-1 text-light-text-primary dark:text-dark-text-primary">
                                                {{ result.data.name }}
                                            </span>
                                            <span class="text-xs text-light-text-muted dark:text-dark-text-muted">
                                                {{ result.data.team.name }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="px-4 py-2 bg-light-bg-elevated dark:bg-dark-bg-elevated border-t border-light-border-subtle dark:border-dark-border-subtle flex items-center justify-between text-xs text-light-text-muted dark:text-dark-text-muted">
                            <div class="flex items-center gap-4">
                                <span><kbd class="px-1.5 py-0.5 bg-light-bg-surface dark:bg-dark-bg-surface rounded">↑↓</kbd> Navigate</span>
                                <span><kbd class="px-1.5 py-0.5 bg-light-bg-surface dark:bg-dark-bg-surface rounded">Enter</kbd> Select</span>
                                <span><kbd class="px-1.5 py-0.5 bg-light-bg-surface dark:bg-dark-bg-surface rounded">Esc</kbd> Close</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
