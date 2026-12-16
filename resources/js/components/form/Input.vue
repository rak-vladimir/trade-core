<script setup lang="ts">
import { computed, type InputTypeHTMLAttribute } from 'vue';

import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { FormValue, Size } from '@/types/ui';

interface Props {
    id?: string;
    name?: string;
    type?: InputTypeHTMLAttribute;
    scale?: Size;
    required?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    type: 'text',
    scale: 'md',
    required: undefined,
});

const { id, name, describedBy, invalid, required: fieldRequired } = useFieldAttributes(props);
const required = computed(() => props.required ?? fieldRequired.value);

const model = defineModel<FormValue>({
    set: (value) => String(value ?? ''),
});
</script>

<template>
    <input
        :id="id"
        v-model="model"
        :name="name"
        :type="props.type"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
        class="input"
        :class="[`control-${props.scale}`, { 'input-error': invalid }]"
        :required="required"
    />
</template>
