<script setup lang="ts">
import { provide, ref, watch } from 'vue';
import { useRoute } from 'vue-router';

import { navbarKey } from './navbar';

const route = useRoute();

const openDropdown = ref<string | null>(null);

function isOpen(name: string): boolean {
    return openDropdown.value === name;
}

function toggleDropdown(name: string): void {
    openDropdown.value = isOpen(name) ? null : name;
}

function closeDropdown(): void {
    openDropdown.value = null;
}

provide(navbarKey, {
    isOpen,
    toggleDropdown,
    closeDropdown,
});

watch(() => route.fullPath, closeDropdown);
</script>

<template>
    <nav class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between px-6">
        <div class="flex items-center gap-8">
            <slot name="brand" />

            <div class="flex items-center gap-1">
                <slot />
            </div>
        </div>

        <div class="flex items-center gap-3">
            <slot name="actions" />
        </div>
    </nav>
</template>
