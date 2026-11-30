<script setup lang="ts">
import { computed } from 'vue';

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';
type ControlScale = 'sm' | 'md' | 'lg';
type ButtonType = 'button' | 'submit' | 'reset';

interface Props {
    variant?: ButtonVariant;
    scale?: ControlScale;
    type?: ButtonType;
    disabled?: boolean;
    loading?: boolean;
    block?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    scale: 'md',
    type: 'button',
    disabled: false,
    loading: false,
    block: false,
});

const classes = computed(() => [
    'btn',
    `btn-${props.variant}`,
    `control-${props.scale}`,
    {
        'btn-block': props.block,
    },
]);
</script>

<template>
    <button :type="type" :class="classes" :disabled="disabled || loading" :aria-busy="loading || undefined">
        <svg v-if="loading" class="btn-spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
        </svg>

        <slot v-if="!loading" name="leading" />

        <slot />

        <slot name="trailing" />
    </button>
</template>
