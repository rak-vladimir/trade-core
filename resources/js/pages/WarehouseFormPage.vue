<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useForm } from '@/composables/useForm';
import { getWarehouse } from '@/services/warehouse';
import type { Warehouse, WarehouseData } from '@/types/warehouse';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Textarea from '@/components/form/Textarea.vue';
import Toggle from '@/components/form/Toggle.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

const route = useRoute();
const router = useRouter();

const warehouseId = computed(() => Number(route.params.id));
const isEdit = computed(() => route.name === 'warehouses.edit');

const isLoading = ref(true);
const isReady = ref(false);
const error = ref('');

const form = useForm<WarehouseData>({
    code: '',
    name: '',
    address: '',
    is_active: true,
});

function fillForm(warehouse: Warehouse): void {
    Object.assign(form, {
        code: warehouse.code,
        name: warehouse.name,
        address: warehouse.address ?? '',
        is_active: warehouse.is_active,
    });

    form.defaults();
}

async function loadData(): Promise<void> {
    isLoading.value = true;
    error.value = '';

    try {
        if (isEdit.value) {
            const warehouse = await getWarehouse(warehouseId.value);

            fillForm(warehouse);
        }

        isReady.value = true;
    } catch {
        error.value = 'loadError';
    } finally {
        isLoading.value = false;
    }
}

async function submit(): Promise<void> {
    if (!isReady.value || form.processing) {
        return;
    }

    error.value = '';

    form.transform((data) => ({
        ...data,
        code: data.code.trim(),
        name: data.name.trim(),
        address: data.address.trim() || null,
    }));

    try {
        if (isEdit.value) {
            await form.put(`/warehouses/${warehouseId.value}`);
        } else {
            await form.post('/warehouses');
        }

        await router.push({ name: 'warehouses' });
    } catch {
        error.value = 'saveError';
    }
}

onMounted(loadData);
</script>

<template>
    <section class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t(isEdit ? 'warehouses.editing' : 'warehouses.creation') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('warehouses.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <Alert v-else-if="error === 'loadError'" variant="danger">
                {{ $t('warehouses.loadError') }}
            </Alert>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="code" trans="fields.code" required>
                        <Input v-model="form.code" maxlength="255" autocomplete="off" required />
                    </Field>

                    <Field for="name" trans="fields.name" required>
                        <Input v-model="form.name" maxlength="255" autocomplete="off" required />
                    </Field>

                    <Field for="address" trans="fields.address">
                        <Textarea v-model="form.address" :rows="3" />
                    </Field>

                    <Field for="is_active" trans="fields.status">
                        <Toggle id="is_active" v-model="form.is_active" type="switch">
                            {{ form.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                        </Toggle>
                    </Field>

                    <Alert v-if="error === 'saveError'" variant="danger">
                        {{ $t('warehouses.saveError') }}
                    </Alert>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" @click="router.push({ name: 'warehouses' })">
                            {{ $t('actions.cancel') }}
                        </Button>

                        <Button type="submit" :loading="form.processing" :disabled="!isReady || form.processing">
                            {{ $t('actions.save') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>
    </section>
</template>
