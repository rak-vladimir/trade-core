<script setup lang="ts">
import type { InputTypeHTMLAttribute } from 'vue';

import type { ControlScale } from './types';

interface Props {
    type?: InputTypeHTMLAttribute;
    scale?: ControlScale;
}

withDefaults(defineProps<Props>(), {
    type: 'text',
    scale: 'md',
});

const model = defineModel<string>();
</script>

<template>
    <input v-model="model" :type="type" class="input" :class="`control-${scale}`" />
</template>
