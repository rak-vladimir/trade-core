<script setup lang="ts">
import { onMounted, ref } from 'vue';

import type { FilterParams } from '@/composables/useFilter';
import { useFilter } from '@/composables/useFilter';
import { getCustomers, getOrders } from '@/services/sales';
import { getWarehouses } from '@/services/warehouse';
import type { Customer, Order, OrderStatus } from '@/types/sales';
import type { Warehouse } from '@/types/warehouse';
import i18n from '@/i18n';

import Field from '@/components/form/Field.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { formatMoney, parseDecimal } from '@/utils/money';
import FieldGroup from '@/components/form/FieldGroup.vue';

interface OrderFilters extends Record<string, unknown> {
    customer_id: number | null;
    warehouse_id: number | null;
    status: OrderStatus | null;
    date_from: string;
    date_to: string;
}

let requestId = 0;

const orders = ref<Order[]>([]);
const customers = ref<Customer[]>([]);
const warehouses = ref<Warehouse[]>([]);

const isLoading = ref(false);
const error = ref('');
const filtersError = ref('');

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<OrderFilters>({
    initialFilters: {
        customer_id: null,
        warehouse_id: null,
        status: null,
        date_from: '',
        date_to: '',
    },
    initialSortBy: 'created_at',
    initialSortDirection: 'desc',
    onChange: (params) => void loadOrders(params),
});

async function loadOrders(params: FilterParams): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = '';

    try {
        const response = await getOrders(params);

        if (currentRequestId !== requestId) {
            return;
        }

        orders.value = response.data;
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
        const [customersResponse, warehousesResponse] = await Promise.all([
            getCustomers({ per_page: 100 }),
            getWarehouses({ per_page: 100 }),
        ]);

        customers.value = customersResponse.data;
        warehouses.value = warehousesResponse.data;
    } catch {
        filtersError.value = 'filtersLoadError';
    }
}

function formatAmount(order: Order): string {
    const amount = parseDecimal(order.total_amount);

    return amount === null ? '—' : formatMoney(amount, order.currency);
}

function formatDate(date: string): string {
    return new Intl.DateTimeFormat(i18n.global.locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(date));
}

function statusVariant(status: OrderStatus): 'success' | 'danger' | 'warning' {
    switch (status) {
        case 'shipped':
            return 'success';
        case 'cancelled':
            return 'danger';
        default:
            return 'warning';
    }
}

onMounted(loadFilters);
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('orders.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('orders.description') }}
                </p>
            </div>

            <Button :to="{ name: 'orders.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <Field for="search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('orders.searchPlaceholder')" autocomplete="off" />
                </Field>

                <Field for="customer_id" trans="fields.customer">
                    <Select v-model="filter.filters.customer_id">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                {{ customer.name }}
                            </option>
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

                <Field for="status" trans="fields.status">
                    <Select v-model="filter.filters.status">
                        <template #options>
                            <option :value="null">{{ $t('common.all') }}</option>
                            <option value="confirmed">{{ $t('statuses.confirmed') }}</option>
                            <option value="shipped">{{ $t('statuses.shipped') }}</option>
                            <option value="cancelled">{{ $t('statuses.cancelled') }}</option>
                        </template>
                    </Select>
                </Field>

                <Field for="date_from" trans="orders.dateFrom">
                    <Input v-model="filter.filters.date_from" type="date" />
                </Field>

                <Field for="date_to" trans="orders.dateTo">
                    <Input v-model="filter.filters.date_to" type="date" />
                </Field>

                <FieldGroup>
                    <Field for="sort" trans="fields.sortBy" class="flex-1">
                        <Select v-model="filter.sortBy">
                            <template #options>
                                <option value="number">{{ $t('fields.number') }}</option>
                                <option value="status">{{ $t('fields.status') }}</option>
                                <option value="total_amount">{{ $t('fields.totalAmount') }}</option>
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

            <p v-if="filtersError" role="alert" class="text-sm text-red-600">
                {{ $t(`orders.${filtersError}`) }}
            </p>

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>
        </Card>

        <Card class="overflow-hidden !p-0">
            <div v-if="error" role="alert" class="p-6 text-sm text-red-600">
                {{ $t(`orders.${error}`) }}
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.number') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.customer') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.warehouse') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.totalAmount') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.createdAt') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="order in orders" :key="order.id">
                            <td class="px-6 py-4 font-mono font-medium">
                                <RouterLink :to="{ name: 'orders.show', params: { id: order.id } }" class="hover:text-blue-600">
                                    {{ order.number }}
                                </RouterLink>
                            </td>

                            <td class="px-6 py-4 text-gray-700">
                                {{ order.customer.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-700">
                                {{ order.warehouse.name }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ formatAmount(order) }}
                            </td>

                            <td class="px-6 py-4">
                                <Badge :variant="statusVariant(order.status)">
                                    {{ $t(`statuses.${order.status}`) }}
                                </Badge>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                {{ formatDate(order.created_at) }}
                            </td>
                        </tr>

                        <tr v-if="!isLoading && orders.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('orders.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && orders.length === 0">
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
