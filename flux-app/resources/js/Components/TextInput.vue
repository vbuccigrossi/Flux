<script setup lang="ts">
import { onMounted, ref } from 'vue';

const model = defineModel<string>({ required: true });

const input = ref<HTMLInputElement | null>(null);

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value?.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <input
        class="w-full rounded-lg border border-dark-border-subtle bg-dark-bg-elevated text-dark-text-primary placeholder-dark-text-muted shadow-sm focus:border-dark-accent-cyan focus:ring-1 focus:ring-dark-accent-cyan focus:outline-none px-4 py-2 transition-colors"
        v-model="model"
        ref="input"
    />
</template>
