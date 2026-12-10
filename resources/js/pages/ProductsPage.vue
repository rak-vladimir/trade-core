<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';

import { FilterParams, useFilter } from '@/composables/useFilter';
import { getProducts } from '@/services/catalog';
import { useCatalogStore } from '@/stores/catalog';
import type { Category, Product } from '@/types/catalog';

import i18n from '@/i18n';
import Input from '@/components/form/Input.vue';
import Field from '@/components/form/Field.vue';
import Select from '@/components/form/Select.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Badge from '@/components/ui/Badge.vue';
import Pagination from '@/components/ui/Pagination.vue';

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
    const currency = catalog.currenciesById.get(product.currency_id);

    const amount = new Intl.NumberFormat(i18n.global.locale.value, {
        maximumFractionDigits: currency?.decimal_places ?? 2,
    }).format(Number(product.price));

    return currency ? `${amount} ${currency.symbol}` : amount;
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

        <Card class="space-y-4">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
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

                <Field for="sort" trans="fields.sortBy">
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
            </div>

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>

            <p v-if="categoriesError" role="alert" class="text-sm text-red-600">
                {{ $t(`products.${categoriesError}`) }}
            </p>
        </Card>

        <Card class="overflow-hidden !p-0">
            <div v-if="error" role="alert" class="p-6 text-sm text-red-600">
                {{ $t(`products.${error}`) }}
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.sku') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.category') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.price') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="product in products" :key="product.id">
                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ product.sku }}
                            </td>

                            <td class="px-6 py-4 font-medium text-gray-900">
                                <RouterLink :to="{ name: 'products.edit', params: { id: product.id } }" class="hover:text-blue-600">
                                    {{ product.name }}
                                </RouterLink>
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
                        </tr>

                        <tr v-if="!isLoading && products.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('products.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && products.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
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
