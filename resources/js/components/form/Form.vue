<script setup lang="ts">
import { provide } from 'vue';

import type { FormContext } from './context';
import { FORM_CONTEXT_KEY } from './context';

interface Props {
    form: FormContext;
}

const props = defineProps<Props>();

provide(FORM_CONTEXT_KEY, props.form);
</script>

<template>
    <form>
        <slot :form="form" :errors="form.errors" :processing="form.processing" :has-errors="form.hasErrors" />
    </form>
</template>
