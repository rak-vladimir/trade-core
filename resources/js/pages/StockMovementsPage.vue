<script setup lang="ts">
import { onMounted, ref } from 'vue';

import type { FilterParams } from '@/composables/useFilter';
import { useFilter } from '@/composables/useFilter';
import { getProducts } from '@/services/catalog';
import { getStockMovements } from '@/services/stock';
import { getWarehouses } from '@/services/warehouse';
import type { Product } from '@/types/catalog';
import type { StockMovement, StockMovementType } from '@/types/stock';
import type { Warehouse } from '@/types/warehouse';
import { formatQuantity } from '@/utils/quantity';
import i18n from '@/i18n';

import Field from '@/components/form/Field.vue';
import Select from '@/components/form/Select.vue';
import Input from '@/components/form/Input.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';

interface StockMovementFilters extends Record<string, unknown> {
    type: StockMovementType | null;
    warehouse_id: number | null;
    product_id: number | null;
    date_from: string;
    date_to: string;
}

let requestId = 0;

const movements = ref<StockMovement[]>([]);
const warehouses = ref<Warehouse[]>([]);
const products = ref<Product[]>([]);

const isLoading = ref(false);
const error = ref('');
const filtersError = ref('');

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<StockMovementFilters>({
    initialFilters: {
        type: null,
        warehouse_id: null,
        product_id: null,
        date_from: '',
        date_to: '',
    },
    initialSortBy: null,
    onChange: (params) => {
        const { date_from, date_to, ...rest } = params;

        void loadMovements({
            ...rest,
            ...(date_from ? { date_from } : {}),
            ...(date_to ? { date_to } : {}),
        });
    },
});

async function loadMovements(params: FilterParams): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = '';

    try {
        const response = await getStockMovements(params);

        if (currentRequestId !== requestId) {
            return;
        }

        movements.value = response.data;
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

async function loadFilters(): Promise<void> {
    try {
        const [warehouseResponse, productResponse] = await Promise.all([
            getWarehouses({ per_page: 100, sort: 'name', direction: 'asc' }),
            getProducts({ per_page: 100, sort: 'name', direction: 'asc' }),
        ]);

        warehouses.value = warehouseResponse.data;
        products.value = productResponse.data;
    } catch {
        filtersError.value = 'filtersLoadError';
    }
}

function formatDate(date: string): string {
    return new Intl.DateTimeFormat(i18n.global.locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(date));
}

function warehouseName(warehouse: StockMovement['from_warehouse']): string {
    return warehouse ? `${warehouse.name} (${warehouse.code})` : '—';
}

onMounted(loadFilters);
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('stockMovements.title') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('stockMovements.description') }}
            </p>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <Field for="type" trans="fields.type">
                    <Select v-model="filter.filters.type">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option value="receipt">{{ $t('stockMovements.types.receipt') }}</option>
                            <option value="write_off">{{ $t('stockMovements.types.write_off') }}</option>
                            <option value="transfer">{{ $t('stockMovements.types.transfer') }}</option>
                        </template>
                    </Select>
                </Field>

                <Field for="warehouse_id" trans="fields.warehouse">
                    <Select v-model="filter.filters.warehouse_id">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                {{ warehouse.name }} ({{ warehouse.code }})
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

                <Field for="date_from" trans="stockMovements.dateFrom">
                    <Input v-model="filter.filters.date_from" type="date" />
                </Field>

                <Field for="date_to" trans="stockMovements.dateTo">
                    <Input v-model="filter.filters.date_to" type="date" />
                </Field>
            </div>

            <p v-if="filtersError" role="alert" class="text-sm text-red-600">
                {{ $t(`stockMovements.${filtersError}`) }}
            </p>

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t(`stockMovements.${error}`) }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.createdAt') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.type') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.product') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('fields.quantity') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.warehouse') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.reference') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.comment') }}</th>
                            <th class="px-6 py-4">{{ $t('stockMovements.createdBy') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="movement in movements" :key="movement.id">
                            <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                {{ formatDate(movement.created_at) }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ $t(`stockMovements.types.${movement.type}`) }}
                            </td>

                            <td class="px-6 py-4">
                                <p class="font-medium text-gray-900">
                                    {{ movement.product.name }}
                                </p>
                                <p class="font-mono text-xs text-gray-500">
                                    {{ movement.product.sku }}
                                </p>
                            </td>

                            <td class="px-6 py-4 text-right font-medium whitespace-nowrap tabular-nums">
                                {{ formatQuantity(movement.quantity, movement.product.unit.decimal_places) }}
                                <span class="ml-1 text-gray-500">
                                    {{ $t(`units.${movement.product.unit.code}.name`) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                <template v-if="movement.type === 'receipt'">
                                    {{ warehouseName(movement.to_warehouse) }}
                                </template>
                                <template v-else-if="movement.type === 'write_off'">
                                    {{ warehouseName(movement.from_warehouse) }}
                                </template>
                                <template v-else>
                                    {{ warehouseName(movement.from_warehouse) }}
                                    <span class="mx-1 text-gray-400">→</span>
                                    {{ warehouseName(movement.to_warehouse) }}
                                </template>
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ movement.reference || '—' }}
                            </td>

                            <td class="max-w-xs px-6 py-4 whitespace-pre-wrap text-gray-600">
                                {{ movement.comment || '—' }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ movement.user?.name || '—' }}
                            </td>
                        </tr>

                        <tr v-if="!isLoading && movements.length === 0">
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('stockMovements.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && movements.length === 0">
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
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
