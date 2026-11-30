<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';

import type { FilterParams } from '@/composables/useFilter';
import { useFilter } from '@/composables/useFilter';
import { getCategories, getProducts } from '@/services/catalog';
import type { Category, Product } from '@/types/catalog';
import i18n from '@/i18n';
import Input from '@/components/form/Input.vue';
import Field from '@/components/form/Field.vue';
import Select from '@/components/form/Select.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Badge from '@/components/ui/Badge.vue';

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
const categories = ref<Category[]>([]);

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

const canGoPrevious = computed(() => filter.page > 1);

const canGoNext = computed(() => filter.page < pagination.value.last_page);

function previousPage(): void {
    if (canGoPrevious.value) {
        filter.page--;
    }
}

function nextPage(): void {
    if (canGoNext.value) {
        filter.page++;
    }
}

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

    append(categories.value);

    return result;
});

/*function setCategory(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    filter.filters.category_id = value ? Number(value) : null;
}*/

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
        categories.value = await getCategories();
    } catch {
        categoriesError.value = 'categoriesLoadError';
    }
}

function formatPrice(product: Product): string {
    const amount = new Intl.NumberFormat(i18n.global.locale.value, {
        maximumFractionDigits: product.currency.decimal_places,
    }).format(Number(product.price));

    return `${amount} ${product.currency.symbol}`;
}

onMounted(loadCategories);
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('catalog.products.title') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('catalog.products.description') }}
            </p>
        </div>

        <Card class="space-y-4">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <Field for="product-search" trans="catalog.products.search">
                    <Input
                        id="product-search"
                        v-model="filter.search"
                        type="search"
                        :placeholder="$t('catalog.products.searchPlaceholder')"
                        autocomplete="off"
                    />
                </Field>

                <Field for="product-category" trans="catalog.products.category">
                    <Select id="product-category" v-model="filter.filters.category_id" :placeholder="$t('catalog.products.category')">
                        <template #options>
                            <option v-for="category in categoryOptions" :key="category.id" :value="category.id">
                                {{ `${'— '.repeat(category.depth)}${category.name}` }}
                            </option>
                        </template>
                    </Select>
                </Field>

                <Field for="product-sort" trans="catalog.products.sortBy">
                    <Select id="product-sort" v-model="filter.sortBy">
                        <template #options>
                            <option value="name">{{ $t('catalog.products.name') }}</option>
                            <option value="sku">{{ $t('catalog.products.sku') }}</option>
                            <option value="price">{{ $t('catalog.products.price') }}</option>
                            <option value="created_at">{{ $t('catalog.products.createdAt') }}</option>
                        </template>
                    </Select>
                </Field>

                <Field for="product-direction" trans="catalog.products.sortDirection">
                    <Select id="product-direction" v-model="filter.sortDirection">
                        <template #options>
                            <option value="asc">{{ $t('catalog.products.ascending') }}</option>
                            <option value="desc">{{ $t('catalog.products.descending') }}</option>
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
                {{ $t(`catalog.products.${categoriesError}`) }}
            </p>
        </Card>

        <Card class="overflow-hidden !p-0">
            <div v-if="error" role="alert" class="p-6 text-sm text-red-600">
                {{ $t(`catalog.products.${error}`) }}
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('catalog.products.sku') }}</th>
                            <th class="px-6 py-4">{{ $t('catalog.products.name') }}</th>
                            <th class="px-6 py-4">{{ $t('catalog.products.category') }}</th>
                            <th class="px-6 py-4">{{ $t('catalog.products.price') }}</th>
                            <th class="px-6 py-4">{{ $t('catalog.products.status') }}</th>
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
                                {{ product.category?.name ?? '—' }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ formatPrice(product) }}
                            </td>

                            <td class="px-6 py-4">
                                <Badge :variant="product.is_active ? 'success' : 'danger'">
                                    {{ product.is_active ? $t('catalog.products.active') : $t('catalog.products.inactive') }}
                                </Badge>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && products.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('catalog.products.empty') }}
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
                <p class="text-sm text-gray-500">{{ $t('catalog.products.total') }}: {{ pagination.total }}</p>

                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" :disabled="!canGoPrevious || isLoading" @click="previousPage">
                        {{ $t('catalog.products.previous') }}
                    </button>

                    <span class="text-sm text-gray-600"> {{ pagination.current_page }} / {{ pagination.last_page }} </span>

                    <button type="button" class="btn btn-secondary btn-sm" :disabled="!canGoNext || isLoading" @click="nextPage">
                        {{ $t('catalog.products.next') }}
                    </button>
                </div>
            </div>
        </Card>
    </section>
</template>
