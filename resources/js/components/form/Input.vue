<script setup lang="ts">
import type { InputTypeHTMLAttribute } from 'vue';

import type { Size } from '@/types/ui';

interface Props {
    type?: InputTypeHTMLAttribute;
    scale?: Size;
}

withDefaults(defineProps<Props>(), {
    type: 'text',
    scale: 'md',
});

const model = defineModel<string>({
    set: (value) => String(value ?? ''),
});
</script>

<template>
    <input v-model="model" :type="type" class="input" :class="`control-${scale}`" />
</template>
