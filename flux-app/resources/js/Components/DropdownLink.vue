<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2 text-start text-sm leading-5 text-light-text-primary dark:text-dark-text-primary transition duration-150 ease-in-out hover:bg-light-bg-elevated dark:hover:bg-dark-bg-elevated hover:text-light-accent-cyan dark:hover:text-dark-accent-cyan focus:outline-none"
    >
        <slot />
    </Link>
</template>
