<script setup lang="ts">
import type { Size } from '@/types/ui';

interface Props {
    scale?: Size;
}

const props = defineProps<Props>();
</script>

<template>
    <div class="field-group" :class="props.scale && props.scale !== 'md' ? `field-group-${props.scale}` : null">
        <slot />
    </div>
</template>
