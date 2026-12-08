<script setup lang="ts">
import { computed, inject, provide, useId } from 'vue';
import { useI18n } from 'vue-i18n';

import { FIELD_CONTEXT_KEY, FORM_CONTEXT_KEY } from './context';

const { t } = useI18n();

interface Props {
    for?: string;
    name?: string;
    label?: string;
    trans?: string;
    required?: boolean;
    hint?: string;
    error?: string | string[];
}

const props = withDefaults(defineProps<Props>(), {
    required: false,
});

const form = inject(FORM_CONTEXT_KEY, null);

const generatedId = useId();

const fieldId = computed(() => props.for ?? props.name ?? generatedId);
const fieldName = computed(() => props.name ?? props.for ?? generatedId);

const hintId = computed(() => `${fieldId.value}-hint`);
const errorId = computed(() => `${fieldId.value}-error`);

const errorKey = computed(() => props.name ?? props.for);
const error = computed(() => props.error ?? (errorKey.value ? form?.errors[errorKey.value] : undefined));
const errorMessages = computed(() => {
    if (Array.isArray(error.value)) {
        return error.value;
    }

    return error.value ? [error.value] : [];
});

const errorMessage = computed(() => errorMessages.value[0]);

const invalid = computed(() => errorMessages.value.length > 0);

const describedBy = computed(() => {
    const ids: string[] = [];

    if (props.hint) {
        ids.push(hintId.value);
    }

    if (invalid.value) {
        ids.push(errorId.value);
    }

    return ids.length ? ids.join(' ') : undefined;
});

provide(FIELD_CONTEXT_KEY, {
    id: fieldId,
    name: fieldName,
    describedBy,
    invalid,
    error: errorMessage,
});
</script>

<template>
    <div class="min-w-0">
        <label v-if="label ?? trans" :for="fieldId" class="label">
            {{ label ?? t(trans ?? '') }}

            <span v-if="required" class="text-red-600" aria-hidden="true"> * </span>
        </label>

        <slot :input-id="fieldId" :described-by="describedBy" :invalid="invalid" />

        <p v-if="hint" :id="hintId" class="mt-1 text-sm text-gray-500">
            {{ hint }}
        </p>

        <div v-if="invalid" :id="errorId" class="field-error" role="alert">
            <p v-for="(message, index) in errorMessages" :key="index">
                {{ message }}
            </p>
        </div>
    </div>
</template>
