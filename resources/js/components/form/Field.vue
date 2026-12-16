<script setup lang="ts">
import { computed, inject, provide, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';

import type { Size } from '@/types/ui';
import { getError } from './utils';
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
    scale?: Size;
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
const error = computed(() => props.error ?? (errorKey.value && form ? getError(form.errors, errorKey.value) : undefined));

const errorMessages = computed(() => {
    if (Array.isArray(error.value)) {
        return error.value;
    }

    return error.value ? [error.value] : [];
});

const errorMessage = computed(() => errorMessages.value[0]);
const invalid = computed(() => errorMessages.value.length > 0);

const errorDismissed = ref(false);

watch(error, () => {
    errorDismissed.value = false;
});

const showError = computed(() => invalid.value && !errorDismissed.value);

const describedBy = computed(() => {
    const ids: string[] = [];

    if (props.hint) {
        ids.push(hintId.value);
    }

    if (showError.value) {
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
    required: computed(() => props.required),
});
</script>

<template>
    <div class="field" :class="props.scale && props.scale !== 'md' ? `field-${props.scale}` : null">
        <label v-if="label ?? trans" :for="fieldId" class="label">
            {{ label ?? t(trans ?? '') }}

            <span v-if="required" class="text-red-600" aria-hidden="true"> * </span>
        </label>

        <slot :input-id="fieldId" :described-by="describedBy" :invalid="invalid" />

        <p v-if="hint" :id="hintId" class="field-hint mt-1 text-gray-500">
            {{ hint }}
        </p>

        <div
            v-if="showError"
            :id="errorId"
            class="absolute top-full left-0 z-10 mt-1 flex w-max max-w-full items-start gap-2 rounded bg-red-600 px-2 py-1 text-xs text-white shadow"
            role="alert"
        >
            <div>
                <p v-for="(message, index) in errorMessages" :key="index">
                    {{ message }}
                </p>
            </div>

            <button
                type="button"
                class="flex size-5 shrink-0 items-center justify-center text-lg leading-none font-bold hover:text-red-200"
                aria-label="Close error"
                @click="errorDismissed = true"
            >
                &times;
            </button>
        </div>
    </div>
</template>
