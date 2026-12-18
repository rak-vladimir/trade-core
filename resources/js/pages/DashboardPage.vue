<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { getDashboard } from '@/services/dashboard';
import type { DashboardData } from '@/types/dashboard';
import type { OrderStatus } from '@/types/sales';
import { formatMoneyValue } from '@/utils/money';
import { formatQuantity } from '@/utils/quantity';
import { formatDate } from '@/utils/date';

import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

const dashboard = ref<DashboardData | null>(null);
const isLoading = ref(true);
const error = ref(false);

const statuses: OrderStatus[] = ['draft', 'confirmed', 'shipped', 'cancelled'];

const countItems = [
    { key: 'products', route: 'products' },
    { key: 'customers', route: 'customers' },
    { key: 'warehouses', route: 'warehouses' },
    { key: 'orders', route: 'orders' },
] as const;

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

function warehouseName(warehouse: NonNullable<DashboardData['latest_stock_movements'][number]['from_warehouse']>): string {
    return `${warehouse.name} (${warehouse.code})`;
}

async function loadDashboard(): Promise<void> {
    isLoading.value = true;
    error.value = false;

    try {
        dashboard.value = await getDashboard();
    } catch {
        error.value = true;
    } finally {
        isLoading.value = false;
    }
}

onMounted(loadDashboard);
</script>

<template>
    <section class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('dashboard.title') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('dashboard.description') }}
            </p>
        </div>

        <Alert v-if="error" variant="danger">
            {{ $t('dashboard.loadError') }}
        </Alert>

        <template v-if="dashboard">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <RouterLink
                    v-for="item in countItems"
                    :key="item.key"
                    :to="{ name: item.route }"
                    class="block rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                >
                    <Card class="h-full transition hover:border-gray-300 hover:shadow-sm">
                        <p class="text-sm text-gray-500">
                            {{ $t(`dashboard.counts.${item.key}`) }}
                        </p>

                        <p class="mt-2 text-3xl font-semibold tabular-nums">
                            {{ dashboard.counts[item.key] }}
                        </p>
                    </Card>
                </RouterLink>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <Card>
                    <h2 class="font-semibold">
                        {{ $t('dashboard.ordersByStatus') }}
                    </h2>

                    <div class="mt-4 grid grid-cols-2 gap-4">
                        <div v-for="status in statuses" :key="status" class="rounded-lg bg-gray-50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm text-gray-600">
                                    {{ $t(`statuses.${status}`) }}
                                </span>

                                <Badge :variant="statusVariant(status)">
                                    {{ dashboard.orders_by_status[status] }}
                                </Badge>
                            </div>
                        </div>
                    </div>
                </Card>

                <Card>
                    <h2 class="font-semibold">
                        {{ $t('dashboard.monthlySales') }}
                    </h2>

                    <div v-if="dashboard.sales.length" class="mt-4 space-y-3">
                        <div
                            v-for="sale in dashboard.sales"
                            :key="sale.currency_id"
                            class="flex items-center justify-between gap-4 rounded-lg bg-gray-50 p-4"
                        >
                            <span class="text-sm text-gray-600">
                                {{ sale.currency_code }}
                            </span>

                            <span class="text-lg font-semibold tabular-nums">
                                {{
                                    formatMoneyValue(sale.total_amount, {
                                        symbol: sale.currency_symbol,
                                        decimal_places: sale.currency_decimal_places,
                                    })
                                }}
                            </span>
                        </div>
                    </div>

                    <p v-else class="mt-4 text-sm text-gray-500">
                        {{ $t('common.noData') }}
                    </p>
                </Card>
            </div>

            <Card class="overflow-hidden !p-0">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                    <h2 class="font-semibold">
                        {{ $t('dashboard.latestOrders') }}
                    </h2>

                    <Button :to="{ name: 'orders' }" variant="secondary" scale="sm">
                        {{ $t('dashboard.viewAll') }}
                    </Button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-4">{{ $t('fields.number') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.customer') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.totalAmount') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.createdAt') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="order in dashboard.latest_orders" :key="order.id">
                                <td class="px-6 py-4 font-mono font-medium">
                                    <RouterLink :to="{ name: 'orders.show', params: { id: order.id } }" class="hover:text-blue-600">
                                        {{ order.number }}
                                    </RouterLink>
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ order.customer.name }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    {{ formatMoneyValue(order.total_amount, order.currency) }}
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

                            <tr v-if="dashboard.latest_orders.length === 0">
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    {{ $t('common.noData') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <Card class="overflow-hidden !p-0">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                    <h2 class="font-semibold">
                        {{ $t('dashboard.latestStockMovements') }}
                    </h2>

                    <Button :to="{ name: 'stock-movements' }" variant="secondary" scale="sm">
                        {{ $t('dashboard.viewAll') }}
                    </Button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-4">{{ $t('fields.createdAt') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.type') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.product') }}</th>
                                <th class="px-6 py-4 text-right">{{ $t('fields.quantity') }}</th>
                                <th class="px-6 py-4">{{ $t('fields.warehouse') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="movement in dashboard.latest_stock_movements" :key="movement.id">
                                <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                    {{ formatDate(movement.created_at) }}
                                </td>

                                <td class="px-6 py-4">
                                    {{ $t(`stockMovements.types.${movement.type}`) }}
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ movement.product.name }}</p>
                                    <p class="text-xs text-gray-500">{{ movement.product.sku }}</p>
                                </td>

                                <td class="px-6 py-4 text-right tabular-nums">
                                    {{ formatQuantity(movement.quantity, movement.product.unit.decimal_places) }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    <template v-if="movement.type === 'receipt'">
                                        {{ movement.to_warehouse ? warehouseName(movement.to_warehouse) : '—' }}
                                    </template>
                                    <template v-else-if="movement.type === 'write_off'">
                                        {{ movement.from_warehouse ? warehouseName(movement.from_warehouse) : '—' }}
                                    </template>
                                    <template v-else>
                                        {{ movement.from_warehouse ? warehouseName(movement.from_warehouse) : '—' }}
                                        <span class="mx-1 text-gray-400">→</span>
                                        {{ movement.to_warehouse ? warehouseName(movement.to_warehouse) : '—' }}
                                    </template>
                                </td>
                            </tr>

                            <tr v-if="dashboard.latest_stock_movements.length === 0">
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    {{ $t('common.noData') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </template>

        <Card v-else-if="isLoading">
            <p class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </p>
        </Card>
    </section>
</template>
