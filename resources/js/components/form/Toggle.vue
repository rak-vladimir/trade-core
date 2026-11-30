<script setup lang="ts">
import { computed, inject, useId } from 'vue';

import { FIELD_CONTEXT_KEY } from './context';
import type { ControlScale } from './types';

type ToggleType = 'check' | 'radio' | 'switch';
type ToggleValue = boolean | string | number;

interface Props {
    type?: ToggleType;
    scale?: ControlScale;
    value?: string | number;
    id?: string;
    name?: string;
    disabled?: boolean;
    required?: boolean;
}
const props = withDefaults(defineProps<Props>(), {
    type: 'check',
    scale: 'md',
    disabled: false,
    required: false,
});

const model = defineModel<ToggleValue>();
const field = inject(FIELD_CONTEXT_KEY, null);

const generatedId = useId();
const inputId = computed(() => {
    if (props.id) {
        return props.id;
    }

    if (props.type === 'radio') {
        return `${field?.id.value ?? 'toggle'}-${generatedId}`;
    }

    return field?.id.value ?? generatedId;
});
const inputName = computed(() => props.name ?? field?.name.value);
const describedBy = computed(() => field?.describedBy.value);
const invalid = computed(() => field?.invalid.value || undefined);
const checked = computed(() => {
    if (props.type === 'radio') {
        return model.value === props.value;
    }

    return model.value === true;
});

function handleChange(event: Event): void {
    const input = event.target as HTMLInputElement;

    if (props.type === 'radio') {
        model.value = props.value;
        return;
    }

    model.value = input.checked;
}
</script>

<template>
    <label class="toggle-label" :class="`toggle-label-${props.scale}`">
        <input
            :id="inputId"
            :name="inputName"
            :type="props.type === 'radio' ? 'radio' : 'checkbox'"
            :value="props.type === 'radio' ? props.value : undefined"
            :checked="checked"
            :disabled="props.disabled"
            :required="props.required"
            :aria-invalid="invalid"
            :aria-describedby="describedBy"
            class="toggle peer"
            :class="[
                `toggle-${props.scale}`,
                {
                    'toggle-error': invalid,
                    'toggle-switch-input': props.type === 'switch',
                },
            ]"
            @change="handleChange"
        />

        <span v-if="props.type === 'switch'" class="toggle-switch-track" aria-hidden="true">
            <span class="toggle-switch-thumb" />
        </span>

        <span v-if="$slots.default" class="toggle-label-text">
            <slot />
        </span>
    </label>
</template>
