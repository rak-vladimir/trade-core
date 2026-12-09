import { computed, inject } from 'vue';

import { FIELD_CONTEXT_KEY } from '@/components/form/context';

interface FieldAttributesOptions {
    id?: string;
    name?: string;
}

export function useFieldAttributes(props: FieldAttributesOptions) {
    const field = inject(FIELD_CONTEXT_KEY, null);

    const id = computed(() => props.id ?? field?.id.value);
    const name = computed(() => props.name ?? field?.name.value);

    const describedBy = computed(() => field?.describedBy.value);
    const invalid = computed(() => field?.invalid.value || undefined);

    const required = computed(() => field?.required.value ?? false);

    return {
        id,
        name,
        describedBy,
        invalid,
        required,
    };
}
