<script setup lang="ts">
import { computed, inject, useAttrs } from 'vue';

import { FIELD_CONTEXT_KEY } from './context';
import type { ControlScale } from './types';

interface Props {
    id?: string;
    name?: string;
    scale?: ControlScale;
}

const props = withDefaults(defineProps<Props>(), {
    scale: 'md',
});

const model = defineModel<string>();

const field = inject(FIELD_CONTEXT_KEY, null);
const attrs = useAttrs();

const textareaId = computed(() => props.id ?? field?.id.value);
const textareaName = computed(() => props.name ?? field?.name.value);

const describedBy = computed<string | undefined>(() => {
    return field?.describedBy.value;
});

const invalid = computed<boolean | undefined>(() => {
    return field?.invalid.value || undefined;
});
</script>

<template>
    <textarea
        :id="textareaId"
        v-model="model"
        :name="textareaName"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
        class="input"
        :class="[`control-${props.scale}`, { 'input-error': field?.invalid.value }]"
    />
</template>
