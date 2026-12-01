<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useForm } from '@/composables/useForm';
import { getCategories, getCurrencies, getProduct, getUnits } from '@/services/catalog';
import type { Category, Currency, Product, Unit } from '@/types/catalog';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Textarea from '@/components/form/Textarea.vue';
import Toggle from '@/components/form/Toggle.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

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
}

const route = useRoute();
const router = useRouter();

const productId = computed(() => Number(route.params.id));
const isEdit = computed(() => route.name === 'products.edit');

const isLoading = ref(true);
const isReady = ref(false);
const error = ref('');

const categories = ref<Category[]>([]);
const units = ref<Unit[]>([]);
const currencies = ref<Currency[]>([]);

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
            });

            append(category.children ?? [], depth + 1);
        }
    }

    append(categories.value);

    return result;
});

function fillForm(product: Product): void {
    Object.assign(form, {
        category_id: product.category.id,
        unit_id: product.unit.id,
        currency_id: product.currency.id,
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
        const [loadedCategories, loadedUnits, loadedCurrencies, product] = await Promise.all([
            getCategories({ is_active: true }),
            getUnits(),
            getCurrencies(),
            isEdit.value ? getProduct(productId.value) : Promise.resolve(null),
        ]);

        categories.value = loadedCategories;
        units.value = loadedUnits;
        currencies.value = loadedCurrencies;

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
                {{ $t(isEdit ? 'catalog.products.edit' : 'catalog.products.create') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('catalog.products.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <div v-else-if="error === 'loadError'" role="alert" class="text-sm text-red-600">
                {{ $t('catalog.products.loadError') }}
            </div>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="product-name" name="name" trans="catalog.products.name" required>
                        <Input id="product-name" v-model="form.name" name="name" autocomplete="off" required />
                    </Field>

                    <Field for="product-sku" name="sku" trans="catalog.products.sku" required>
                        <Input id="product-sku" v-model="form.sku" name="sku" autocomplete="off" required />
                    </Field>

                    <Field for="product-category" name="category_id" trans="catalog.products.category" required>
                        <Select id="product-category" v-model="form.category_id" name="category_id" :placeholder="$t('catalog.products.category')">
                            <template #options>
                                <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                                    {{ `${'— '.repeat(category.depth)}${category.name}` }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="product-unit" name="unit_id" trans="catalog.products.unit" required>
                        <Select id="product-unit" v-model="form.unit_id" name="unit_id" :placeholder="$t('catalog.products.unit')">
                            <template #options>
                                <option v-for="unit in units" :key="unit.id" :value="unit.id">
                                    {{ unit.code }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="product-currency" name="currency_id" trans="catalog.products.currency" required>
                        <Select id="product-currency" v-model="form.currency_id" name="currency_id" :placeholder="$t('catalog.products.currency')">
                            <template #options>
                                <option v-for="currency in currencies" :key="currency.id" :value="currency.id">
                                    {{ currency.code }} — {{ currency.name }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="product-price" name="price" trans="catalog.products.price" required>
                        <Input
                            id="product-price"
                            v-model="form.price"
                            name="price"
                            type="number"
                            min="0.0001"
                            max="9999999999999999.9999"
                            step="0.0001"
                            required
                        />
                    </Field>

                    <Field for="product-description" name="description" trans="catalog.products.description">
                        <Textarea id="product-description" v-model="form.description" name="description" :rows="4" />
                    </Field>

                    <Field for="product-active" name="is_active" trans="catalog.products.status">
                        <Toggle id="product-active" v-model="form.is_active" type="switch">
                            {{ $t('catalog.products.active') }}
                        </Toggle>
                    </Field>

                    <p v-if="error === 'saveError'" role="alert" class="text-sm text-red-600">
                        {{ $t('catalog.products.saveError') }}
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
