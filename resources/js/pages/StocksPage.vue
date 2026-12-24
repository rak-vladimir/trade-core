<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { useFilter } from '@/composables/useFilter';
import { getProducts } from '@/services/catalog';
import { getWarehouses } from '@/services/warehouse';
import { getStocks } from '@/services/stock';
import { formatQuantity } from '@/utils/quantity';

import type { Product } from '@/types/catalog';
import type { Stock } from '@/types/stock';
import type { Warehouse } from '@/types/warehouse';

import Field from '@/components/form/Field.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Alert from '@/components/ui/Alert.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';
import Button from '@/components/ui/Button.vue';
import FieldGroup from '@/components/form/FieldGroup.vue';

interface StockFilters extends Record<string, unknown> {
    warehouse_id: number | null;
    product_id: number | null;
}

let requestId = 0;

const stocks = ref<Stock[]>([]);
const warehouses = ref<Warehouse[]>([]);
const products = ref<Product[]>([]);

const isLoading = ref(false);
const error = ref(false);
const filtersError = ref(false);

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<StockFilters>({
    initialFilters: {
        warehouse_id: null,
        product_id: null,
    },
    initialSortBy: 'created_at',
    initialSortDirection: 'desc',
    onChange: (params) => void loadStocks(params),
});

async function loadStocks(params: Record<string, unknown>): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = false;

    try {
        const response = await getStocks(params);

        if (currentRequestId !== requestId) {
            return;
        }

        stocks.value = response.data;
        pagination.value = response.meta;
    } catch {
        if (currentRequestId === requestId) {
            error.value = true;
        }
    } finally {
        if (currentRequestId === requestId) {
            isLoading.value = false;
        }
    }
}

async function loadFilterOptions(): Promise<void> {
    try {
        const [warehouseResponse, productResponse] = await Promise.all([
            getWarehouses({ per_page: 100, sort: 'name', direction: 'asc' }),
            getProducts({ per_page: 100, sort: 'name', direction: 'asc' }),
        ]);

        warehouses.value = warehouseResponse.data;
        products.value = productResponse.data;
    } catch {
        filtersError.value = true;
    }
}

onMounted(loadFilterOptions);
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('stocks.title') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('stocks.description') }}
            </p>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <Field for="search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('stocks.searchPlaceholder')" autocomplete="off" />
                </Field>

                <Field for="warehouse_id" trans="fields.warehouse">
                    <Select v-model="filter.filters.warehouse_id">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                {{ warehouse.name }}
                            </option>
                        </template>
                    </Select>
                </Field>

                <Field for="product_id" trans="fields.product">
                    <Select v-model="filter.filters.product_id">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option v-for="product in products" :key="product.id" :value="product.id">
                                {{ product.name }} ({{ product.sku }})
                            </option>
                        </template>
                    </Select>
                </Field>

                <FieldGroup>
                    <Field for="sort" trans="fields.sortBy" class="flex-1">
                        <Select id="sort" v-model="filter.sortBy">
                            <template #options>
                                <option value="created_at">{{ $t('fields.createdAt') }}</option>
                                <option value="quantity">{{ $t('fields.quantity') }}</option>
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

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p v-if="filtersError" role="alert" class="text-sm text-red-600">
                    {{ $t('stocks.filtersLoadError') }}
                </p>

                <div class="ml-auto flex items-center gap-3">
                    <Button variant="secondary" scale="sm" @click="filter.reset()">
                        {{ $t('actions.reset') }}
                    </Button>
                </div>
            </div>
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t('stocks.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.warehouse') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.sku') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.product') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('fields.quantity') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('fields.reservedQuantity') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('fields.availableQuantity') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="stock in stocks" :key="stock.id">
                            <td class="px-6 py-4 text-gray-600">
                                {{ stock.warehouse.name }}
                            </td>

                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ stock.product.sku }}
                            </td>

                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ stock.product.name }}
                            </td>

                            <td class="px-6 py-4 text-right font-medium tabular-nums">
                                {{ formatQuantity(stock.quantity, stock.product.unit.decimal_places) }}
                                <span class="ml-1 text-gray-500">
                                    {{ $t(`units.${stock.product.unit.code}.name`) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-right text-gray-600 tabular-nums">
                                {{ formatQuantity(stock.reserved_quantity, stock.product.unit.decimal_places) }}
                            </td>

                            <td class="px-6 py-4 text-right font-medium tabular-nums">
                                {{ formatQuantity(stock.available_quantity, stock.product.unit.decimal_places) }}
                            </td>
                        </tr>

                        <tr v-if="!isLoading && stocks.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('stocks.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && stocks.length === 0">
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
