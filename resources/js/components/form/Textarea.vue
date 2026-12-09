<script setup lang="ts">
import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { FormValue, Size } from '@/types/ui';
import { computed } from 'vue';

interface Props {
    id?: string;
    name?: string;
    scale?: Size;
    required?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    scale: 'md',
    required: undefined,
});

const model = defineModel<FormValue>({ default: '' });

const { id, name, describedBy, invalid, required: fieldRequired } = useFieldAttributes(props);
const required = computed(() => props.required ?? fieldRequired.value);
</script>

<template>
    <textarea
        :id="id"
        v-model="model"
        :name="name"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
        class="textarea"
        :class="[`control-${props.scale}`, { 'input-error': invalid }]"
        :required="required"
    />
</template>
