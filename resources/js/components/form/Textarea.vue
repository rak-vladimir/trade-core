<script setup lang="ts">
import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { Size } from '@/types/ui';

interface Props {
    id?: string;
    name?: string;
    scale?: Size;
}

const props = withDefaults(defineProps<Props>(), {
    scale: 'md',
});

const model = defineModel<string>();

const { id, name, describedBy, invalid } = useFieldAttributes(props);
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
    />
</template>
