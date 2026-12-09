<script setup lang="ts">
import { computed, useId } from 'vue';

import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { Size } from '@/types/ui';

type ToggleType = 'check' | 'radio' | 'switch';
type ToggleValue = boolean | string | number;

interface Props {
    type?: ToggleType;
    scale?: Size;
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
    required: undefined,
});

const model = defineModel<ToggleValue>();

const generatedId = useId();
const { id, name, describedBy, invalid, required: fieldRequired } = useFieldAttributes(props);
const required = computed(() => props.required ?? fieldRequired.value);

const inputId = computed(() => {
    if (props.id) {
        return props.id;
    }

    if (props.type === 'radio') {
        return `${id.value ?? 'toggle'}-${generatedId}`;
    }

    return id.value ?? generatedId;
});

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
            :name="name"
            :type="props.type === 'radio' ? 'radio' : 'checkbox'"
            :value="props.type === 'radio' ? props.value : undefined"
            :checked="checked"
            :disabled="props.disabled"
            :required="required"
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
