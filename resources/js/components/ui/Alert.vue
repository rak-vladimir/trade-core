<script setup lang="ts">
import type { AlertVariant } from '@/types/ui';

interface Props {
    variant?: AlertVariant;
    dismissible?: boolean;
}

withDefaults(defineProps<Props>(), {
    variant: 'info',
    dismissible: false,
});

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <div class="alert" :class="`alert-${variant}`" role="alert" aria-atomic="true">
        <div class="min-w-0 flex-1">
            <div v-if="$slots.title" class="alert-title">
                <slot name="title" />
            </div>

            <slot />
        </div>

        <button v-if="dismissible" type="button" class="alert-close" :aria-label="$t('actions.close')" @click="emit('close')">
            <span aria-hidden="true">×</span>
        </button>
    </div>
</template>
