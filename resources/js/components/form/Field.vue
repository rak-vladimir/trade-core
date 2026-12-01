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
    error?: string;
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

const invalid = computed(() => Boolean(error.value));

const describedBy = computed(() => {
    const ids: string[] = [];

    if (props.hint) {
        ids.push(hintId.value);
    }

    if (error.value) {
        ids.push(errorId.value);
    }

    return ids.length ? ids.join(' ') : undefined;
});

provide(FIELD_CONTEXT_KEY, {
    id: fieldId,
    name: fieldName,
    describedBy,
    invalid,
    error,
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

        <p v-if="error" :id="errorId" class="field-error" role="alert">
            {{ error }}
        </p>
    </div>
</template>
