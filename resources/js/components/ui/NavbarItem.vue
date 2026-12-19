<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router';

interface Props {
    to: RouteLocationRaw;
    variant?: 'default' | 'dropdown';
}

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <RouterLink
        :to="to"
        class="transition"
        :class="
            variant === 'dropdown'
                ? 'block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900'
                : 'rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900'
        "
        active-class="bg-gray-100 text-gray-900"
    >
        <slot />
    </RouterLink>
</template>
