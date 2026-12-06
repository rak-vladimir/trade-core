<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useForm } from '@/composables/useForm';
import { getCustomer } from '@/services/sales';
import type { Customer } from '@/types/sales';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Textarea from '@/components/form/Textarea.vue';
import Toggle from '@/components/form/Toggle.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface CustomerFormData {
    name: string;
    email: string;
    phone: string;
    address: string;
    notes: string;
    is_active: boolean;
}

const route = useRoute();
const router = useRouter();

const customerId = computed(() => Number(route.params.id));
const isEdit = computed(() => route.name === 'customers.edit');

const isLoading = ref(true);
const isReady = ref(false);
const error = ref('');

const form = useForm<CustomerFormData>({
    name: '',
    email: '',
    phone: '',
    address: '',
    notes: '',
    is_active: true,
});

function fillForm(customer: Customer): void {
    Object.assign(form, {
        name: customer.name,
        email: customer.email ?? '',
        phone: customer.phone ?? '',
        address: customer.address ?? '',
        notes: customer.notes ?? '',
        is_active: customer.is_active,
    });

    form.defaults();
}

async function loadData(): Promise<void> {
    isLoading.value = true;
    error.value = '';

    try {
        if (isEdit.value) {
            const customer = await getCustomer(customerId.value);
            fillForm(customer);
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
        name: data.name.trim(),
        email: data.email.trim().toLowerCase() || null,
        phone: data.phone.trim() || null,
        address: data.address.trim() || null,
        notes: data.notes.trim() || null,
    }));

    try {
        if (isEdit.value) {
            await form.put(`/customers/${customerId.value}`);
        } else {
            await form.post('/customers');
        }

        await router.push({ name: 'customers' });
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
                {{ $t(isEdit ? 'customers.editing' : 'customers.creation') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('customers.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <Alert v-else-if="error === 'loadError'" variant="danger">
                {{ $t('customers.loadError') }}
            </Alert>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="name" trans="fields.name" required>
                        <Input v-model.trim="form.name" maxlength="255" autocomplete="off" required />
                    </Field>

                    <Field for="email" trans="fields.email">
                        <Input v-model.trim="form.email" type="email" maxlength="255" autocomplete="email" />
                    </Field>

                    <Field for="phone" trans="fields.phone">
                        <Input v-model.trim="form.phone" type="tel" maxlength="30" autocomplete="tel" />
                    </Field>

                    <Field for="address" trans="fields.address">
                        <Textarea v-model="form.address" :rows="3" />
                    </Field>

                    <Field for="notes" trans="fields.notes">
                        <Textarea v-model="form.notes" :rows="4" />
                    </Field>

                    <Field for="is_active" trans="fields.status">
                        <Toggle id="is_active" v-model="form.is_active" type="switch">
                            {{ form.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                        </Toggle>
                    </Field>

                    <Alert v-if="error === 'saveError'" variant="danger">
                        {{ $t('customers.saveError') }}
                    </Alert>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" @click="router.push({ name: 'customers' })">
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
