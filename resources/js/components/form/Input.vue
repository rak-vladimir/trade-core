<script setup lang="ts">
import type { InputTypeHTMLAttribute } from 'vue';

import { useFieldAttributes } from '@/composables/useFieldAttributes';
import type { FormValue, Size } from '@/types/ui';

interface Props {
    id?: string;
    name?: string;
    type?: InputTypeHTMLAttribute;
    scale?: Size;
}

const props = withDefaults(defineProps<Props>(), {
    type: 'text',
    scale: 'md',
});

const { id, name, describedBy, invalid } = useFieldAttributes(props);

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
        :class="`control-${props.scale}`"
    />
</template>
