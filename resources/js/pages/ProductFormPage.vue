<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { ApiError } from '@/services/api-errors';
import { useForm } from '@/composables/useForm';
import { getProduct } from '@/services/catalog';
import { useCatalogStore } from '@/stores/catalog';

import type { Category, Product } from '@/types/catalog';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Textarea from '@/components/form/Textarea.vue';
import Toggle from '@/components/form/Toggle.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Alert from '@/components/ui/Alert.vue';

interface ProductFormData {
    category_id: number | null;
    unit_id: number | null;
    currency_id: number | null;
    sku: string;
    name: string;
    description: string;
    price: string;
    is_active: boolean;
}

interface CategoryOption {
    id: number;
    name: string;
    depth: number;
    is_active: boolean;
}

const route = useRoute();
const router = useRouter();
const catalog = useCatalogStore();

const productId = computed(() => Number(route.params.id));
const isEdit = computed(() => route.name === 'products.edit');

const isLoading = ref(true);
const isReady = ref(false);
const error = ref('');

const form = useForm<ProductFormData>({
    category_id: null,
    unit_id: null,
    currency_id: null,
    sku: '',
    name: '',
    description: '',
    price: '',
    is_active: true,
});

const categoryOptions = computed<CategoryOption[]>(() => {
    const result: CategoryOption[] = [];

    function append(items: Category[], depth = 0): void {
        for (const category of items) {
            result.push({
                id: category.id,
                name: category.name,
                depth,
                is_active: category.is_active,
            });

            append(category.children ?? [], depth + 1);
        }
    }

    append(catalog.categories);

    return result;
});

function fillForm(product: Product): void {
    Object.assign(form, {
        category_id: product.category_id,
        unit_id: product.unit_id,
        currency_id: product.currency_id,
        sku: product.sku,
        name: product.name,
        description: product.description ?? '',
        price: product.price,
        is_active: product.is_active,
    });

    form.defaults();
}

async function loadData(): Promise<void> {
    isLoading.value = true;
    error.value = '';

    try {
        const [, product] = await Promise.all([catalog.load(), isEdit.value ? getProduct(productId.value) : Promise.resolve(null)]);

        if (product) {
            fillForm(product);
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
        description: data.description.trim() || null,
    }));

    try {
        if (isEdit.value) {
            await form.put(`/products/${productId.value}`);
        } else {
            await form.post('/products');
        }

        await router.push({ name: 'products' });
    } catch (exception: unknown) {
        if (!(exception instanceof ApiError && exception.status === 422 && exception.hasValidationErrors)) {
            error.value = 'saveError';
        }
    }
}

onMounted(loadData);
</script>

<template>
    <section class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t(isEdit ? 'products.editing' : 'products.creation') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('products.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <Alert v-else-if="error === 'loadError'" variant="danger">
                {{ $t('products.loadError') }}
            </Alert>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="name" trans="fields.name" required>
                        <Input v-model.trim="form.name" autocomplete="off" />
                    </Field>

                    <Field for="sku" trans="fields.sku" required>
                        <Input v-model.trim="form.sku" autocomplete="off" />
                    </Field>

                    <Field for="category_id" trans="fields.category" required>
                        <Select v-model="form.category_id" :placeholder="$t('fields.category')">
                            <template #options>
                                <option
                                    v-for="category in categoryOptions"
                                    :key="category.id"
                                    :value="category.id"
                                    :disabled="!category.is_active && category.id !== form.category_id"
                                >
                                    {{ `${'— '.repeat(category.depth)}${category.name}` }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="unit_id" trans="fields.unit" required>
                        <Select v-model="form.unit_id" :placeholder="$t('fields.unit')">
                            <template #options>
                                <option v-for="unit in catalog.units" :key="unit.id" :value="unit.id">
                                    {{ $t(`units.${unit.code}.name`) }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="currency_id" trans="fields.currency" required>
                        <Select v-model="form.currency_id" :placeholder="$t('fields.currency')">
                            <template #options>
                                <option v-for="currency in catalog.currencies" :key="currency.id" :value="currency.id">
                                    {{ currency.code }} — {{ currency.name }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="price" trans="fields.price" required>
                        <Input v-model="form.price" type="number" min="0.0001" max="9999999999999999.9999" step="0.0001" />
                    </Field>

                    <Field for="description" trans="fields.description">
                        <Textarea v-model="form.description" :rows="4" />
                    </Field>

                    <Field for="is_active" trans="fields.status">
                        <Toggle id="is_active" v-model="form.is_active" type="switch">
                            {{ form.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                        </Toggle>
                    </Field>

                    <p v-if="error === 'saveError'" role="alert" class="text-sm text-red-600">
                        {{ $t('products.saveError') }}
                    </p>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" @click="router.push({ name: 'products' })">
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
