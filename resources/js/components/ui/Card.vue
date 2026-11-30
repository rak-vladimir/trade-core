<script setup lang="ts">
import type { CardVariant, Size } from '@/types/ui';

interface Props {
    variant?: CardVariant;
    padding?: Size;
}
withDefaults(defineProps<Props>(), {
    variant: 'default',
    padding: 'md',
});
</script>

<template>
    <div
        class="card"
        :class="[
            `card-${padding}`,
            {
                'card-flat': variant === 'flat',
            },
        ]"
    >
        <slot />
    </div>
</template>
