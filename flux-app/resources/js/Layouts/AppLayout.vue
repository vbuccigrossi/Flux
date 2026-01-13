<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CommandPalette from '@/Components/CommandPalette.vue';
import axios from 'axios';

interface Team {
    id: number;
    name: string;
    slug: string;
    projects_count?: number;
}

interface Notification {
    id: number;
    type: string;
    title: string;
    message: string;
    link: string | null;
    read_at: string | null;
    created_at: string;
    actor?: {
        id: number;
        name: string;
        email: string;
    };
}

const page = usePage();
const user = computed(() => page.props.auth.user);
const teams = computed(() => (page.props.teams as Team[]) || []);

const sidebarCollapsed = ref(false);
const showCommandPalette = ref(false);
const showUserMenu = ref(false);
const showTeamSwitcher = ref(false);
const showShortcutsHelp = ref(false);
const showNotifications = ref(false);

// Notifications state
const notifications = ref<Notification[]>([]);
const unreadCount = ref(0);
const loadingNotifications = ref(false);

// Fetch notifications from API
const fetchNotifications = async () => {
    try {
        loadingNotifications.value = true;
        const response = await axios.get(route('notifications.index'));
        notifications.value = response.data.notifications;
        unreadCount.value = response.data.unread_count;
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    } finally {
        loadingNotifications.value = false;
    }
};

// Mark single notification as read
const markAsRead = async (notification: Notification) => {
    if (notification.read_at) return;

    try {
        await axios.post(route('notifications.markAsRead', notification.id));
        notification.read_at = new Date().toISOString();
        unreadCount.value = Math.max(0, unreadCount.value - 1);
    } catch (error) {
        console.error('Failed to mark notification as read:', error);
    }
};

// Mark all notifications as read
const markAllAsRead = async () => {
    try {
        await axios.post(route('notifications.markAllAsRead'));
        notifications.value.forEach(n => n.read_at = new Date().toISOString());
        unreadCount.value = 0;
    } catch (error) {
        console.error('Failed to mark all notifications as read:', error);
    }
};

// Handle notification click - mark as read and navigate
const handleNotificationClick = async (notification: Notification) => {
    await markAsRead(notification);
    showNotifications.value = false;
    if (notification.link) {
        router.visit(notification.link);
    }
};

// Format relative time
const formatRelativeTime = (dateString: string): string => {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return 'just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    if (diffDays < 7) return `${diffDays}d ago`;
    return date.toLocaleDateString();
};

// Get notification icon based on type
const getNotificationIcon = (type: string): string => {
    switch (type) {
        case 'assigned': return 'user-plus';
        case 'commented': return 'message';
        case 'status_changed': return 'refresh';
        case 'mentioned': return 'at';
        default: return 'bell';
    }
};

// Get current team from URL or first team
const currentTeam = computed(() => {
    if (teams.value && teams.value.length > 0) {
        return teams.value[0];
    }
    return null;
});

// Check if user is typing in an input field
const isTyping = () => {
    const activeElement = document.activeElement;
    if (!activeElement) return false;
    const tagName = activeElement.tagName.toLowerCase();
    return tagName === 'input' || tagName === 'textarea' || tagName === 'select' ||
           (activeElement as HTMLElement).isContentEditable;
};

// Keyboard shortcuts
const handleKeyDown = (e: KeyboardEvent) => {
    // Cmd/Ctrl + K - Open command palette
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        showCommandPalette.value = !showCommandPalette.value;
        return;
    }

    // Cmd/Ctrl + B - Toggle sidebar
    if ((e.metaKey || e.ctrlKey) && e.key === 'b') {
        e.preventDefault();
        sidebarCollapsed.value = !sidebarCollapsed.value;
        return;
    }

    // Escape - Close all modals/menus
    if (e.key === 'Escape') {
        showUserMenu.value = false;
        showTeamSwitcher.value = false;
        showCommandPalette.value = false;
        showShortcutsHelp.value = false;
        showNotifications.value = false;
        return;
    }

    // Don't trigger shortcuts when typing in input fields
    if (isTyping()) return;

    // C - Create new ticket
    if (e.key === 'c' || e.key === 'C') {
        e.preventDefault();
        router.visit(route('tickets.create'));
        return;
    }

    // / - Open command palette (search)
    if (e.key === '/') {
        e.preventDefault();
        showCommandPalette.value = true;
        return;
    }

    // G then T - Go to tickets
    // G then P - Go to projects
    // G then D - Go to dashboard
    if (e.key === 'g' || e.key === 'G') {
        const handleSecondKey = (e2: KeyboardEvent) => {
            window.removeEventListener('keydown', handleSecondKey);
            if (e2.key === 't' || e2.key === 'T') {
                e2.preventDefault();
                router.visit(route('tickets.index'));
            } else if (e2.key === 'p' || e2.key === 'P') {
                e2.preventDefault();
                router.visit(route('projects.index'));
            } else if (e2.key === 'd' || e2.key === 'D') {
                e2.preventDefault();
                router.visit(route('dashboard'));
            } else if (e2.key === 'h' || e2.key === 'H') {
                e2.preventDefault();
                router.visit(route('teams.index'));
            } else if (e2.key === 'a' || e2.key === 'A') {
                e2.preventDefault();
                router.visit(route('analytics.index'));
            }
        };
        // Listen for second key within 1 second
        window.addEventListener('keydown', handleSecondKey);
        setTimeout(() => window.removeEventListener('keydown', handleSecondKey), 1000);
        return;
    }

    // ? - Show keyboard shortcuts help
    if (e.key === '?' && e.shiftKey) {
        e.preventDefault();
        showShortcutsHelp.value = true;
        return;
    }
};

// Click outside handler to close menus
const handleClickOutside = (e: MouseEvent) => {
    const target = e.target as HTMLElement;
    // Check if click is outside menus
    if (showUserMenu.value && !target.closest('.user-menu-container')) {
        showUserMenu.value = false;
    }
    if (showTeamSwitcher.value && !target.closest('.team-switcher-container')) {
        showTeamSwitcher.value = false;
    }
    if (showNotifications.value && !target.closest('.notifications-container')) {
        showNotifications.value = false;
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
    document.addEventListener('click', handleClickOutside);
    fetchNotifications();
    // Poll for new notifications every 30 seconds
    const notificationInterval = setInterval(fetchNotifications, 30000);
    // Clean up interval on unmount
    onUnmounted(() => clearInterval(notificationInterval));
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
    document.removeEventListener('click', handleClickOutside);
});

// Navigation items
const mainNavItems = [
    { name: 'Dashboard', href: 'dashboard', icon: 'home', routeCheck: 'dashboard' },
    { name: 'My Issues', href: 'tickets.index', icon: 'inbox', routeCheck: 'tickets.*' },
];

const workspaceNavItems = [
    { name: 'Teams', href: 'teams.index', icon: 'users', routeCheck: 'teams.*' },
    { name: 'Projects', href: 'projects.index', icon: 'folder', routeCheck: 'projects.*' },
    { name: 'Analytics', href: 'analytics.index', icon: 'chart', routeCheck: 'analytics.*' },
];

const isActiveRoute = (routeCheck: string) => {
    const current = page.url;
    if (routeCheck.endsWith('.*')) {
        const base = routeCheck.replace('.*', '');
        return current.includes(`/${base.replace('.', '/')}`);
    }
    return (page.props as any).ziggy?.location?.includes(routeCheck.replace('.', '/'));
};
</script>

<template>
    <div class="min-h-screen bg-dark-bg flex">
        <!-- Cyberpunk Grid Background -->
        <div class="fixed inset-0 pointer-events-none">
            <!-- Grid pattern -->
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: linear-gradient(rgba(58, 245, 255, 0.5) 1px, transparent 1px), linear-gradient(90deg, rgba(58, 245, 255, 0.5) 1px, transparent 1px); background-size: 50px 50px;">
            </div>
            <!-- Gradient overlay -->
            <div class="absolute inset-0 bg-gradient-to-br from-dark-accent-cyan/5 via-transparent to-dark-accent-magenta/5"></div>
        </div>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed left-0 top-0 h-full z-40 flex flex-col transition-all duration-300 ease-out',
                'bg-dark-bg-surface/80 backdrop-blur-xl border-r border-dark-border-subtle',
                sidebarCollapsed ? 'w-16' : 'w-64'
            ]"
        >
            <!-- Sidebar glow effect -->
            <div class="absolute inset-y-0 right-0 w-px bg-gradient-to-b from-dark-accent-cyan/50 via-dark-accent-magenta/30 to-dark-accent-cyan/50"></div>

            <!-- Logo Area -->
            <div class="h-16 flex items-center px-4 border-b border-dark-border-subtle">
                <Link :href="route('dashboard')" class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-dark-accent-cyan to-dark-accent-magenta p-[1px]">
                        <div class="w-full h-full rounded-[7px] bg-dark-bg-surface flex items-center justify-center">
                            <svg viewBox="0 0 24 24" class="w-5 h-5 text-dark-accent-cyan" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                    <span v-if="!sidebarCollapsed" class="font-bold text-lg text-dark-text-primary tracking-wide">
                        FLUX
                    </span>
                </Link>
            </div>

            <!-- Team Switcher -->
            <div v-if="!sidebarCollapsed" class="px-3 py-3 border-b border-dark-border-subtle relative team-switcher-container">
                <button
                    @click.stop="showTeamSwitcher = !showTeamSwitcher"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-lg bg-dark-bg-elevated/50 hover:bg-dark-bg-elevated border border-dark-border-subtle hover:border-dark-accent-cyan/30 transition-all group"
                >
                    <div class="w-6 h-6 rounded bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-xs font-bold text-dark-accent-cyan">
                        {{ currentTeam?.name?.charAt(0) || 'F' }}
                    </div>
                    <span class="flex-1 text-left text-sm text-dark-text-primary truncate">
                        {{ currentTeam?.name || 'All Teams' }}
                    </span>
                    <svg :class="['w-4 h-4 text-dark-text-muted group-hover:text-dark-accent-cyan transition-all', showTeamSwitcher ? 'rotate-180' : '']" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <!-- Team Switcher Dropdown -->
                <Transition
                    enter-active-class="transition ease-out duration-100"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-75"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div
                        v-if="showTeamSwitcher"
                        class="absolute left-3 right-3 top-full mt-1 rounded-xl bg-dark-bg-surface/95 backdrop-blur-xl border border-dark-border-subtle shadow-xl shadow-black/20 py-1 z-[110]"
                    >
                        <div class="px-3 py-2 border-b border-dark-border-subtle">
                            <p class="text-xs font-semibold text-dark-text-muted uppercase tracking-wider">Switch Team</p>
                        </div>
                        <div class="py-1 max-h-48 overflow-y-auto">
                            <template v-if="teams.length > 0">
                                <Link
                                    v-for="team in teams"
                                    :key="team.id"
                                    :href="route('teams.show', team.id)"
                                    class="flex items-center gap-3 px-3 py-2 text-sm text-dark-text-secondary hover:text-dark-text-primary hover:bg-dark-bg-elevated transition-colors"
                                    @click="showTeamSwitcher = false"
                                >
                                    <div class="w-6 h-6 rounded bg-gradient-to-br from-dark-accent-cyan/20 to-dark-accent-magenta/20 flex items-center justify-center text-xs font-bold text-dark-accent-cyan">
                                        {{ team.name.charAt(0) }}
                                    </div>
                                    {{ team.name }}
                                </Link>
                            </template>
                            <div v-else class="px-3 py-2 text-sm text-dark-text-muted">
                                No teams yet
                            </div>
                        </div>
                        <div class="border-t border-dark-border-subtle py-1">
                            <Link
                                :href="route('teams.index')"
                                class="flex items-center gap-2 px-3 py-2 text-sm text-dark-accent-cyan hover:bg-dark-bg-elevated transition-colors"
                                @click="showTeamSwitcher = false"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Manage Teams
                            </Link>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-6">
                <!-- Main Navigation -->
                <div>
                    <p v-if="!sidebarCollapsed" class="px-3 mb-2 text-xs font-semibold text-dark-text-muted uppercase tracking-wider">
                        Main
                    </p>
                    <div class="space-y-1">
                        <Link
                            v-for="item in mainNavItems"
                            :key="item.name"
                            :href="route(item.href)"
                            :class="[
                                'flex items-center gap-3 px-3 py-2 rounded-lg transition-all relative group',
                                isActiveRoute(item.routeCheck)
                                    ? 'bg-dark-accent-cyan/10 text-dark-accent-cyan'
                                    : 'text-dark-text-secondary hover:text-dark-text-primary hover:bg-dark-bg-elevated'
                            ]"
                        >
                            <!-- Active indicator -->
                            <div v-if="isActiveRoute(item.routeCheck)" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 bg-dark-accent-cyan rounded-r shadow-glow-cyan"></div>

                            <!-- Icons -->
                            <svg v-if="item.icon === 'home'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <svg v-if="item.icon === 'inbox'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>

                            <span v-if="!sidebarCollapsed" class="text-sm font-medium">{{ item.name }}</span>
                        </Link>
                    </div>
                </div>

                <!-- Workspace Navigation -->
                <div>
                    <p v-if="!sidebarCollapsed" class="px-3 mb-2 text-xs font-semibold text-dark-text-muted uppercase tracking-wider">
                        Workspace
                    </p>
                    <div class="space-y-1">
                        <Link
                            v-for="item in workspaceNavItems"
                            :key="item.name"
                            :href="route(item.href)"
                            :class="[
                                'flex items-center gap-3 px-3 py-2 rounded-lg transition-all relative group',
                                isActiveRoute(item.routeCheck)
                                    ? 'bg-dark-accent-cyan/10 text-dark-accent-cyan'
                                    : 'text-dark-text-secondary hover:text-dark-text-primary hover:bg-dark-bg-elevated'
                            ]"
                        >
                            <div v-if="isActiveRoute(item.routeCheck)" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-6 bg-dark-accent-cyan rounded-r shadow-glow-cyan"></div>

                            <svg v-if="item.icon === 'users'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <svg v-if="item.icon === 'folder'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                            </svg>
                            <svg v-if="item.icon === 'chart'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>

                            <span v-if="!sidebarCollapsed" class="text-sm font-medium">{{ item.name }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="border-t border-dark-border-subtle p-3">
                <!-- Collapse Toggle -->
                <button
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-dark-text-muted hover:text-dark-text-primary hover:bg-dark-bg-elevated transition-all"
                >
                    <svg :class="['w-5 h-5 transition-transform', sidebarCollapsed ? 'rotate-180' : '']" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                    <span v-if="!sidebarCollapsed" class="text-sm">Collapse</span>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div :class="['flex-1 flex flex-col transition-all duration-300', sidebarCollapsed ? 'ml-16' : 'ml-64']">
            <!-- Top Bar -->
            <header class="h-16 bg-dark-bg-surface/60 backdrop-blur-xl border-b border-dark-border-subtle flex items-center justify-between px-6 sticky top-0 z-30">
                <!-- Left: Page Title -->
                <div class="flex items-center gap-3 min-w-0">
                    <slot name="header">
                        <h1 class="text-lg font-semibold text-dark-text-primary">Dashboard</h1>
                    </slot>
                </div>

                <!-- Right: Page Actions + Global Actions -->
                <div class="flex items-center gap-3 flex-shrink-0">
                    <!-- Page-specific actions -->
                    <slot name="header-actions"></slot>

                    <!-- Separator if there are page actions -->
                    <div v-if="$slots['header-actions']" class="w-px h-6 bg-dark-border-subtle"></div>
                    <!-- Search Button -->
                    <button
                        @click="showCommandPalette = true"
                        class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-dark-bg-elevated/50 border border-dark-border-subtle hover:border-dark-accent-cyan/30 text-dark-text-muted hover:text-dark-text-primary transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span class="text-sm">Search</span>
                        <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-xs bg-dark-bg-surface rounded border border-dark-border-subtle">⌘K</kbd>
                    </button>

                    <!-- Notifications -->
                    <div class="relative notifications-container">
                        <button
                            @click.stop="showNotifications = !showNotifications"
                            class="relative p-2 rounded-lg text-dark-text-muted hover:text-dark-text-primary hover:bg-dark-bg-elevated transition-all"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <!-- Unread count badge -->
                            <span
                                v-if="unreadCount > 0"
                                class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] flex items-center justify-center px-1 text-[10px] font-bold bg-dark-accent-magenta text-white rounded-full"
                            >
                                {{ unreadCount > 99 ? '99+' : unreadCount }}
                            </span>
                        </button>

                        <!-- Notifications Dropdown -->
                        <Transition
                            enter-active-class="transition ease-out duration-100"
                            enter-from-class="transform opacity-0 scale-95"
                            enter-to-class="transform opacity-100 scale-100"
                            leave-active-class="transition ease-in duration-75"
                            leave-from-class="transform opacity-100 scale-100"
                            leave-to-class="transform opacity-0 scale-95"
                        >
                            <div
                                v-if="showNotifications"
                                class="absolute right-0 mt-2 w-96 rounded-xl bg-dark-bg-surface border border-dark-border-subtle shadow-xl shadow-black/20 z-[110] overflow-hidden"
                                @click.stop
                            >
                                <!-- Header -->
                                <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border-subtle">
                                    <h3 class="text-sm font-semibold text-dark-text-primary">Notifications</h3>
                                    <button
                                        v-if="unreadCount > 0"
                                        @click="markAllAsRead"
                                        class="text-xs text-dark-accent-cyan hover:text-dark-accent-cyan/80 transition-colors"
                                    >
                                        Mark all read
                                    </button>
                                </div>

                                <!-- Notifications List -->
                                <div class="max-h-96 overflow-y-auto">
                                    <!-- Loading state -->
                                    <div v-if="loadingNotifications && notifications.length === 0" class="px-4 py-8 text-center">
                                        <div class="w-6 h-6 border-2 border-dark-accent-cyan/30 border-t-dark-accent-cyan rounded-full animate-spin mx-auto mb-2"></div>
                                        <p class="text-sm text-dark-text-muted">Loading notifications...</p>
                                    </div>

                                    <!-- Empty state -->
                                    <div v-else-if="notifications.length === 0" class="px-4 py-8 text-center">
                                        <svg class="w-12 h-12 mx-auto text-dark-text-muted/30 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                        <p class="text-sm text-dark-text-muted">No notifications yet</p>
                                        <p class="text-xs text-dark-text-muted/70 mt-1">You're all caught up!</p>
                                    </div>

                                    <!-- Notification items -->
                                    <template v-else>
                                        <button
                                            v-for="notification in notifications"
                                            :key="notification.id"
                                            @click="handleNotificationClick(notification)"
                                            :class="[
                                                'w-full flex gap-3 px-4 py-3 text-left hover:bg-dark-bg-elevated transition-colors border-b border-dark-border-subtle last:border-0',
                                                !notification.read_at ? 'bg-dark-accent-cyan/5' : ''
                                            ]"
                                        >
                                            <!-- Icon -->
                                            <div :class="[
                                                'flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center',
                                                notification.type === 'assigned' ? 'bg-dark-accent-cyan/20 text-dark-accent-cyan' :
                                                notification.type === 'commented' ? 'bg-dark-accent-magenta/20 text-dark-accent-magenta' :
                                                notification.type === 'status_changed' ? 'bg-dark-status-warning/20 text-dark-status-warning' :
                                                'bg-dark-bg-elevated text-dark-text-muted'
                                            ]">
                                                <!-- Assigned icon -->
                                                <svg v-if="notification.type === 'assigned'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                                </svg>
                                                <!-- Commented icon -->
                                                <svg v-else-if="notification.type === 'commented'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                </svg>
                                                <!-- Status changed icon -->
                                                <svg v-else-if="notification.type === 'status_changed'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <!-- Default bell icon -->
                                                <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                                </svg>
                                            </div>

                                            <!-- Content -->
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-dark-text-primary font-medium truncate">
                                                    {{ notification.title }}
                                                </p>
                                                <p class="text-xs text-dark-text-secondary mt-0.5 line-clamp-2">
                                                    {{ notification.message }}
                                                </p>
                                                <p class="text-xs text-dark-text-muted mt-1">
                                                    {{ formatRelativeTime(notification.created_at) }}
                                                </p>
                                            </div>

                                            <!-- Unread indicator -->
                                            <div v-if="!notification.read_at" class="flex-shrink-0 w-2 h-2 bg-dark-accent-cyan rounded-full mt-2"></div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </Transition>
                    </div>

                    <!-- User Menu -->
                    <div class="relative user-menu-container">
                        <button
                            @click="showUserMenu = !showUserMenu"
                            class="flex items-center gap-3 pl-3 pr-2 py-1.5 rounded-lg hover:bg-dark-bg-elevated transition-all"
                        >
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-dark-accent-cyan to-dark-accent-magenta p-[1px]">
                                <div class="w-full h-full rounded-full bg-dark-bg-surface flex items-center justify-center text-sm font-semibold text-dark-accent-cyan">
                                    {{ user?.name?.charAt(0) || 'U' }}
                                </div>
                            </div>
                            <span class="hidden sm:block text-sm text-dark-text-primary">{{ user?.name }}</span>
                            <svg class="w-4 h-4 text-dark-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <Transition
                            enter-active-class="transition ease-out duration-100"
                            enter-from-class="transform opacity-0 scale-95"
                            enter-to-class="transform opacity-100 scale-100"
                            leave-active-class="transition ease-in duration-75"
                            leave-from-class="transform opacity-100 scale-100"
                            leave-to-class="transform opacity-0 scale-95"
                        >
                            <div
                                v-if="showUserMenu"
                                class="absolute right-0 mt-2 w-56 rounded-xl bg-dark-bg-surface border border-dark-border-subtle shadow-xl shadow-black/20 py-1 z-[110]"
                                @click.stop
                            >
                                <div class="px-4 py-3 border-b border-dark-border-subtle">
                                    <p class="text-sm font-medium text-dark-text-primary">{{ user?.name }}</p>
                                    <p class="text-xs text-dark-text-muted truncate">{{ user?.email }}</p>
                                </div>

                                <div class="py-1">
                                    <Link
                                        :href="route('profile.edit')"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-dark-text-secondary hover:text-dark-text-primary hover:bg-dark-bg-elevated transition-colors"
                                        @click="showUserMenu = false"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        Profile
                                    </Link>
                                    <Link
                                        v-if="user?.is_admin"
                                        :href="route('admin.index')"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-dark-text-secondary hover:text-dark-text-primary hover:bg-dark-bg-elevated transition-colors"
                                        @click="showUserMenu = false"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        Admin Panel
                                    </Link>
                                </div>

                                <div class="border-t border-dark-border-subtle py-1">
                                    <Link
                                        :href="route('logout')"
                                        method="post"
                                        as="button"
                                        class="flex items-center gap-3 w-full px-4 py-2 text-sm text-dark-status-danger hover:bg-dark-bg-elevated transition-colors text-left"
                                        @click="showUserMenu = false"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        Sign out
                                    </Link>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-6">
                <slot />
            </main>
        </div>


        <!-- Command Palette -->
        <CommandPalette :show="showCommandPalette" @close="showCommandPalette = false" />

        <!-- Keyboard Shortcuts Help Modal -->
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showShortcutsHelp"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/70"
                @click.self="showShortcutsHelp = false"
            >
                <div class="bg-dark-bg-surface border border-dark-border-subtle rounded-xl shadow-2xl max-w-lg w-full mx-4 max-h-[80vh] overflow-y-auto">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-dark-border-subtle">
                        <h2 class="text-lg font-semibold text-dark-text-primary">Keyboard Shortcuts</h2>
                        <button
                            @click="showShortcutsHelp = false"
                            class="p-1 text-dark-text-muted hover:text-dark-text-primary transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-6">
                        <!-- Global Shortcuts -->
                        <div>
                            <h3 class="text-sm font-semibold text-dark-accent-cyan uppercase tracking-wider mb-3">Global</h3>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Open search / command palette</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">/</kbd>
                                        <span class="text-dark-text-muted">or</span>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">⌘K</kbd>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Create new ticket</span>
                                    <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">C</kbd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Toggle sidebar</span>
                                    <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">⌘B</kbd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Close modal / menu</span>
                                    <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">Esc</kbd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Show this help</span>
                                    <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">?</kbd>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation Shortcuts -->
                        <div>
                            <h3 class="text-sm font-semibold text-dark-accent-cyan uppercase tracking-wider mb-3">Navigation (G then...)</h3>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Go to Dashboard</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">G</kbd>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">D</kbd>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Go to Tickets</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">G</kbd>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">T</kbd>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Go to Projects</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">G</kbd>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">P</kbd>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Go to Teams</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">G</kbd>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">H</kbd>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-dark-text-secondary">Go to Analytics</span>
                                    <div class="flex gap-1">
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">G</kbd>
                                        <kbd class="px-2 py-1 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded text-dark-text-primary">A</kbd>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-dark-border-subtle bg-dark-bg-elevated/50">
                        <p class="text-xs text-dark-text-muted text-center">
                            Press <kbd class="px-1.5 py-0.5 text-xs bg-dark-bg-elevated border border-dark-border-subtle rounded">Esc</kbd> to close
                        </p>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
