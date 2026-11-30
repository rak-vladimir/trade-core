<script setup lang="ts">
import type { BadgeVariant } from '@/types/ui';

interface Props {
    variant?: BadgeVariant;
}
withDefaults(defineProps<Props>(), {
    variant: 'primary',
});
</script>

<template>
    <span class="badge" :class="`badge-${variant}`">
        <slot />
    </span>
</template>
