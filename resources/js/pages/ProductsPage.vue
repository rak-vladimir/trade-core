<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';

import { formatMoney, parseDecimal } from '@/utils/money';

import { FilterParams, useFilter } from '@/composables/useFilter';
import { getProducts } from '@/services/catalog';
import { useCatalogStore } from '@/stores/catalog';

import { Pencil } from '@lucide/vue';
import Field from '@/components/form/Field.vue';
import FieldGroup from '@/components/form/FieldGroup.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';

import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';

import type { Category, Product } from '@/types/catalog';

type ProductFilters = Record<string, unknown> & {
    category_id: number | null;
};

interface CategoryOption {
    id: number;
    name: string;
    depth: number;
}

let requestId = 0;

const products = ref<Product[]>([]);

const catalog = useCatalogStore();

const isLoading = ref(false);
const error = ref('');
const categoriesError = ref('');

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<ProductFilters>({
    initialFilters: {
        category_id: null,
    },
    initialSortBy: 'name',
    initialSortDirection: 'asc',
    onChange: (params) => void loadProducts(params),
});

const categoryOptions = computed(() => {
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

    append(catalog.categories);

    return result;
});

async function loadProducts(params: FilterParams): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = '';

    try {
        const response = await getProducts(params);

        if (currentRequestId !== requestId) {
            return;
        }

        products.value = response.data;
        pagination.value = response.meta;
    } catch {
        if (currentRequestId === requestId) {
            error.value = 'loadError';
        }
    } finally {
        if (currentRequestId === requestId) {
            isLoading.value = false;
        }
    }
}

async function loadCategories(): Promise<void> {
    try {
        await catalog.load();
    } catch {
        categoriesError.value = 'categoriesLoadError';
    }
}

function formatPrice(product: Product): string {
    const amount = parseDecimal(product.price);
    const currency = catalog.currenciesById.get(product.currency_id) ?? null;

    return amount === null ? '—' : formatMoney(amount, currency);
}

onMounted(loadCategories);
</script>

<template>
    <section class="space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('products.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('products.description') }}
                </p>
            </div>

            <Button :to="{ name: 'products.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <Field for="search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('products.searchPlaceholder')" autocomplete="off" />
                </Field>

                <Field for="category_id" trans="fields.category">
                    <Select v-model="filter.filters.category_id" :placeholder="$t('fields.category')">
                        <template #options>
                            <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                                {{ `${'— '.repeat(category.depth)}${category.name}` }}
                            </option>
                        </template>
                    </Select>
                </Field>

                <FieldGroup>
                    <Field for="sort" trans="fields.sortBy" class="flex-1">
                        <Select v-model="filter.sortBy">
                            <template #options>
                                <option value="name">{{ $t('fields.name') }}</option>
                                <option value="sku">{{ $t('fields.sku') }}</option>
                                <option value="price">{{ $t('fields.price') }}</option>
                                <option value="created_at">{{ $t('fields.createdAt') }}</option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="direction" trans="fields.sortDirection">
                        <Select v-model="filter.sortDirection">
                            <template #options>
                                <option value="asc">{{ $t('common.ascending') }}</option>
                                <option value="desc">{{ $t('common.descending') }}</option>
                            </template>
                        </Select>
                    </Field>
                </FieldGroup>
            </div>

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>

            <Alert v-if="categoriesError" variant="danger">
                {{ $t(`products.${categoriesError}`) }}
            </Alert>
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger">
                {{ $t(`products.${error}`) }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.sku') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.category') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.price') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                            <th class="w-1pct px-6 py-4 text-right">
                                {{ $t('fields.actions') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="product in products" :key="product.id">
                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ product.sku }}
                            </td>

                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ product.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ catalog.categoriesById.get(product.category_id)?.name ?? '—' }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ formatPrice(product) }}
                            </td>

                            <td class="px-6 py-4">
                                <Badge :variant="product.is_active ? 'success' : 'danger'">
                                    {{ product.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                                </Badge>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <Button
                                    variant="ghost"
                                    scale="sm"
                                    :to="{ name: 'products.edit', params: { id: product.id } }"
                                    :aria-label="$t('actions.edit')"
                                    :title="$t('actions.edit')"
                                >
                                    <Pencil :size="16" :stroke-width="1.8" />
                                </Button>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && products.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('products.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && products.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('common.loading') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-500">{{ $t('common.total') }}: {{ pagination.total }}</p>

                <Pagination v-model:page="filter.page" :last-page="pagination.last_page" :disabled="isLoading" />
            </div>
        </Card>
    </section>
</template>
