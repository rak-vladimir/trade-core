<script setup lang="ts">
import { computed, inject, useAttrs } from 'vue';

import { FIELD_CONTEXT_KEY } from './context';
import type { ControlScale, SelectOption } from './types';

interface Props {
    id?: string;
    name?: string;
    options?: SelectOption[];
    valueKey?: string;
    labelKey?: string;
    keyKey?: string;
    scale?: ControlScale;
    placeholder?: string;
}

const props = withDefaults(defineProps<Props>(), {
    options: () => [],
    valueKey: 'id',
    labelKey: 'name',
    scale: 'md',
});

const model = defineModel<string | number | null>();

const field = inject(FIELD_CONTEXT_KEY, null);
const attrs = useAttrs();

const selectId = computed(() => props.id ?? field?.id.value);
const selectName = computed(() => props.name ?? field?.name.value);

const describedBy = computed<string | undefined>(() => {
    return field?.describedBy.value;
});

const invalid = computed<boolean | undefined>(() => {
    return field?.invalid.value || undefined;
});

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
        :id="selectId"
        v-model="model"
        :name="selectName"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
        class="select"
        :class="[`control-${props.scale}`, { 'input-error': field?.invalid.value }]"
    >
        <option v-if="placeholder" :value="null" disabled>
            {{ placeholder }}
        </option>

        <slot name="options">
            <option v-for="option in props.options" :key="getOptionKey(option)" :value="getOptionValue(option)" :disabled="isOptionDisabled(option)">
                {{ getOptionLabel(option) }}
            </option>
        </slot>
    </select>
</template>
