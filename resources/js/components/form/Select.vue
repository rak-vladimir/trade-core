<script setup lang="ts">
import { computed } from 'vue';

import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { SelectOption } from './types';
import type { FormValue, Size } from '@/types/ui';

interface Props {
    id?: string;
    name?: string;
    options?: SelectOption[];
    valueKey?: string;
    labelKey?: string;
    keyKey?: string;
    scale?: Size;
    placeholder?: string;
    required?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    options: () => [],
    valueKey: 'id',
    labelKey: 'name',
    scale: 'md',
    required: undefined,
});

const model = defineModel<FormValue>();

const { id, name, describedBy, invalid, required: fieldRequired } = useFieldAttributes(props);
const required = computed(() => props.required ?? fieldRequired.value);

function getOptionProperty(option: SelectOption, property: string): unknown {
    if (typeof option === 'string') {
        return option;
    }

    return (option as Record<string, unknown>)[property];
}

function getOptionValue(option: SelectOption): string | number {
    const value = getOptionProperty(option, props.valueKey);

    return typeof value === 'string' || typeof value === 'number' ? value : '';
}

function getOptionLabel(option: SelectOption): string {
    const label = getOptionProperty(option, props.labelKey);

    return label == null ? String(getOptionValue(option)) : String(label);
}

function getOptionKey(option: SelectOption): string | number {
    const key = getOptionProperty(option, props.keyKey ?? props.valueKey);

    return typeof key === 'string' || typeof key === 'number' ? key : getOptionValue(option);
}

function isOptionDisabled(option: SelectOption): boolean {
    if (typeof option === 'string') {
        return false;
    }

    return (option as Record<string, unknown>).disabled === true;
}
</script>

<template>
    <select
        :id="id"
        v-model="model"
        :name="name"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
        class="select"
        :class="[`control-${props.scale}`, { 'input-error': invalid }]"
        :required="required"
    >
        <option v-if="placeholder" :value="null" disabled>
            {{ placeholder }}
        </option>

        <slot name="options">
            <option
                v-for="option in props.options"
                :key="getOptionKey(option)"
                :value="getOptionValue(option)"
                :disabled="isOptionDisabled(option)"
            >
                {{ getOptionLabel(option) }}
            </option>
        </slot>
    </select>
</template>
