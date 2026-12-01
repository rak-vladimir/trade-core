<script setup lang="ts">
import { computed, useAttrs } from 'vue';
import type { RouteLocationRaw } from 'vue-router';

import type { ButtonVariant, Size } from '@/types/ui';

defineOptions({
    inheritAttrs: false,
});

type ButtonType = 'button' | 'submit' | 'reset';

interface Props {
    variant?: ButtonVariant;
    scale?: Size;
    type?: ButtonType;
    disabled?: boolean;
    loading?: boolean;
    block?: boolean;
    to?: RouteLocationRaw;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    scale: 'md',
    type: 'button',
    disabled: false,
    loading: false,
    block: false,
});

const attrs = useAttrs();

const isUnavailable = computed(() => props.disabled || props.loading);

const classes = computed(() => [
    'btn',
    `btn-${props.variant}`,
    `control-${props.scale}`,
    {
        'btn-block': props.block,
    },
]);

function handleLinkClick(event: MouseEvent, navigate: (event?: MouseEvent) => void) {
    if (isUnavailable.value) {
        event.preventDefault();
        return;
    }

    navigate(event);
}
</script>

<template>
    <RouterLink v-if="to" v-slot="{ href, navigate }" :to="to" custom>
        <a
            v-bind="attrs"
            :href="href"
            :class="classes"
            :aria-disabled="isUnavailable || undefined"
            :aria-busy="loading || undefined"
            :tabindex="isUnavailable ? -1 : undefined"
            @click="handleLinkClick($event, navigate)"
        >
            <slot name="leading" />
            <slot />
            <slot name="trailing" />
        </a>
    </RouterLink>

    <button v-else v-bind="attrs" :type="type" :class="classes" :disabled="isUnavailable" :aria-busy="loading || undefined">
        <slot name="leading" />
        <slot />
        <slot name="trailing" />
    </button>
</template>
