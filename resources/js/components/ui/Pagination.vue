<script setup lang="ts">
import { computed } from 'vue';

import Button from '@/components/ui/Button.vue';

interface Props {
    lastPage: number;
    disabled?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    disabled: false,
});

const page = defineModel<number>('page', {
    required: true,
});

const canGoPrevious = computed(() => page.value > 1);
const canGoNext = computed(() => page.value < props.lastPage);
</script>

<template>
    <nav class="flex items-center gap-2" :aria-label="$t('common.pagination')">
        <Button variant="secondary" scale="sm" :disabled="disabled || !canGoPrevious" @click="page--">
            {{ $t('actions.previous') }}
        </Button>

        <span class="text-sm whitespace-nowrap text-gray-600" aria-live="polite"> {{ page }} / {{ lastPage }} </span>

        <Button variant="secondary" scale="sm" :disabled="disabled || !canGoNext" @click="page++">
            {{ $t('actions.next') }}
        </Button>
    </nav>
</template>
