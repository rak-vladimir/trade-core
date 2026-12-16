<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';

import { cancelOrder, getOrder, shipOrder } from '@/services/sales';
import type { Order, OrderStatus } from '@/types/sales';
import { formatQuantity } from '@/utils/quantity';
import i18n from '@/i18n';

import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { formatMoney, parseDecimal } from '@/utils/money';

const route = useRoute();

const order = ref<Order | null>(null);
const isLoading = ref(true);
const isProcessing = ref(false);
const error = ref('');

function formatAmount(amount: string): string {
    const parsedAmount = parseDecimal(amount);

    return parsedAmount === null ? '—' : formatMoney(parsedAmount, order.value?.currency ?? null);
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

async function loadOrder(): Promise<void> {
    isLoading.value = true;
    error.value = '';

    try {
        const id = Number(route.params.id);

        if (!Number.isInteger(id) || id < 1) {
            error.value = 'notFound';
            return;
        }

        order.value = await getOrder(id);
    } catch {
        error.value = 'loadError';
    } finally {
        isLoading.value = false;
    }
}

async function performAction(action: 'ship' | 'cancel'): Promise<void> {
    if (!order.value || isProcessing.value) {
        return;
    }

    if (action === 'cancel' && !window.confirm(i18n.global.t('orders.cancelConfirm'))) {
        return;
    }

    isProcessing.value = true;
    error.value = '';

    try {
        order.value = action === 'ship' ? await shipOrder(order.value.id) : await cancelOrder(order.value.id);
    } catch {
        error.value = 'actionError';
    } finally {
        isProcessing.value = false;
    }
}

onMounted(loadOrder);
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('orders.details') }}
                </h1>

                <p v-if="order" class="mt-1 text-sm text-gray-500">
                    {{ order.number }}
                </p>
            </div>

            <Button variant="secondary" :to="{ name: 'orders' }">
                {{ $t('actions.back') }}
            </Button>
        </div>

        <Card v-if="isLoading">
            <p class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </p>
        </Card>

        <Alert v-else-if="error === 'notFound' || error === 'loadError'" variant="danger">
            {{ $t(`orders.${error}`) }}
        </Alert>

        <template v-else-if="order">
            <Alert v-if="error" variant="danger">
                {{ $t(`orders.${error}`) }}
            </Alert>

            <Card class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500">
                            {{ $t('fields.number') }}
                        </p>
                        <p class="text-lg font-semibold">
                            {{ order.number }}
                        </p>
                    </div>

                    <Badge :variant="statusVariant(order.status)">
                        {{ $t(`statuses.${order.status}`) }}
                    </Badge>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-sm text-gray-500">{{ $t('fields.customer') }}</p>
                        <p class="mt-1 font-medium">{{ order.customer.name }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">{{ $t('fields.warehouse') }}</p>
                        <p class="mt-1 font-medium">{{ order.warehouse.name }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">{{ $t('fields.createdAt') }}</p>
                        <p class="mt-1 font-medium">{{ formatDate(order.created_at) }}</p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">{{ $t('orders.createdBy') }}</p>
                        <p class="mt-1 font-medium">{{ order.user.name }}</p>
                    </div>

                    <div v-if="order.comment" class="sm:col-span-2">
                        <p class="text-sm text-gray-500">{{ $t('fields.comment') }}</p>
                        <p class="mt-1 whitespace-pre-wrap">{{ order.comment }}</p>
                    </div>
                </div>
            </Card>

            <Card class="overflow-hidden !p-0">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="font-semibold">
                        {{ $t('orders.items') }}
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-4">{{ $t('fields.product') }}</th>
                                <th class="px-6 py-4 text-right">{{ $t('fields.quantity') }}</th>
                                <th class="px-6 py-4 text-right">{{ $t('fields.price') }}</th>
                                <th class="px-6 py-4 text-right">{{ $t('fields.totalAmount') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="item in order.items" :key="item.id">
                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ item.product.name }}</p>
                                    <p class="text-xs text-gray-500">{{ item.product.sku }}</p>
                                </td>

                                <td class="px-6 py-4 text-right tabular-nums">
                                    {{ formatQuantity(item.quantity, i18n.global.locale.value, item.product.unit.decimal_places) }}
                                </td>

                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    {{ formatAmount(item.unit_price) }}
                                </td>

                                <td class="px-6 py-4 text-right font-medium whitespace-nowrap">
                                    {{ formatAmount(item.total_price) }}
                                </td>
                            </tr>
                        </tbody>

                        <tfoot class="border-t border-gray-200">
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-right font-semibold">
                                    {{ $t('fields.totalAmount') }}
                                </td>
                                <td class="px-6 py-4 text-right text-base font-semibold whitespace-nowrap">
                                    {{ formatAmount(order.total_amount) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </Card>

            <div v-if="order.status === 'confirmed'" class="flex flex-wrap justify-end gap-3">
                <Button variant="danger" :disabled="isProcessing" :loading="isProcessing" @click="performAction('cancel')">
                    {{ $t('orders.cancel') }}
                </Button>

                <Button :disabled="isProcessing" :loading="isProcessing" @click="performAction('ship')">
                    {{ $t('orders.ship') }}
                </Button>
            </div>
        </template>
    </section>
</template>
