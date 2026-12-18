<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';

import { useCatalogStore } from '@/stores/catalog';
import { getQuantityStep } from '@/utils/quantity';
import { calculateLineAmount, formatMoney, parseDecimal } from '@/utils/money';

import { ApiError } from '@/services/api-errors';
import { useForm } from '@/composables/useForm';
import { getProducts } from '@/services/catalog';
import { getCustomers } from '@/services/sales';
import { getWarehouses } from '@/services/warehouse';
import { getStocks } from '@/services/stock';

import type { Product } from '@/types/catalog';
import type { Customer } from '@/types/sales';
import type { Warehouse } from '@/types/warehouse';
import type { Stock } from '@/types/stock';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Textarea from '@/components/form/Textarea.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface OrderItemData {
    key: number;
    product_id: number | null;
    quantity: string;
}

interface OrderFormData {
    customer_id: number | null;
    warehouse_id: number | null;
    comment: string;
    items: OrderItemData[];
}

const router = useRouter();
const catalog = useCatalogStore();

const isLoading = ref(true);
const error = ref<'loadError' | 'saveError' | null>(null);

const customers = ref<Customer[]>([]);
const warehouses = ref<Warehouse[]>([]);
const products = ref<Product[]>([]);
const stocks = ref<Stock[]>([]);
const stocksLoading = ref(false);
const stockLoadError = ref(false);

const availableProducts = computed(() =>
    products.value.filter((product) =>
        stocks.value.some((stock) => stock.product.id === product.id && (parseDecimal(stock.quantity) ?? 0n) > 0n),
    ),
);

function getAvailableQuantity(productId: number | null): string {
    if (productId === null) {
        return '0';
    }

    return stocks.value.find((stock) => stock.product.id === productId)?.quantity ?? '0';
}

const hasInsufficientStock = computed(() =>
    form.items.some((item) => {
        if (item.product_id === null) {
            return false;
        }

        const quantity = parseDecimal(item.quantity);
        const available = parseDecimal(getAvailableQuantity(item.product_id));

        return quantity === null || quantity <= 0n || available === null || quantity > available;
    }),
);

let nextItemKey = 0;

function createOrderItem(): OrderItemData {
    return {
        key: nextItemKey++,
        product_id: null,
        quantity: '1',
    };
}

const form = useForm<OrderFormData>({
    customer_id: null,
    warehouse_id: null,
    comment: '',
    items: [createOrderItem()],
});

const selectedProducts = computed(() => form.items.map((item) => products.value.find((product) => product.id === item.product_id) ?? null));

const quantitySteps = computed(() =>
    selectedProducts.value.map((product) => {
        const decimalPlaces = product ? (catalog.unitsById.get(product.unit_id)?.decimal_places ?? 0) : 0;

        return getQuantityStep(decimalPlaces);
    }),
);

const hasMixedCurrencies = computed(() => {
    const currencyIds = selectedProducts.value
        .filter((product): product is Product => product !== null)
        .map((product) => product.currency_id);

    return new Set(currencyIds).size > 1;
});

const lineAmounts = computed(() =>
    form.items.map((item, index) => {
        const product = selectedProducts.value[index];

        return product ? calculateLineAmount(product.price, item.quantity) : null;
    }),
);

const totalAmount = computed<bigint | null>(() => {
    const amounts = lineAmounts.value;

    if (amounts.some((amount, index) => selectedProducts.value[index] !== null && amount === null)) {
        return null;
    }

    return amounts.reduce<bigint>((total, amount) => total + (amount ?? 0n), 0n);
});

const currency = computed(() => {
    const product = selectedProducts.value.find((item) => item !== null);

    return product ? (catalog.currenciesById.get(product.currency_id) ?? null) : null;
});

async function changeWarehouse(warehouseId: number | null, confirmMessage: (count: number) => string): Promise<void> {
    if (warehouseId === form.warehouse_id || stocksLoading.value || warehouseId === null) {
        return;
    }

    stocksLoading.value = true;
    stockLoadError.value = false;

    try {
        const params = {
            warehouse_id: warehouseId,
            per_page: 100,
        };

        const firstResponse = await getStocks(params);
        const nextStocks = [...firstResponse.data];

        for (let page = firstResponse.meta.current_page + 1; page <= firstResponse.meta.last_page; page++) {
            const response = await getStocks({ ...params, page });
            nextStocks.push(...response.data);
        }

        const positiveStocks = nextStocks.filter((stock) => (parseDecimal(stock.quantity) ?? 0n) > 0n);

        const unavailableItems = form.items.filter((item) => {
            if (item.product_id === null) {
                return false;
            }

            const stock = positiveStocks.find((entry) => entry.product.id === item.product_id);
            const quantity = parseDecimal(item.quantity);
            const available = parseDecimal(stock?.quantity ?? '0');

            return quantity === null || available === null || quantity > available;
        });

        if (unavailableItems.length > 0 && !window.confirm(confirmMessage(unavailableItems.length))) {
            return;
        }

        if (unavailableItems.length > 0) {
            const unavailableKeys = new Set(unavailableItems.map((item) => item.key));

            form.items = form.items.filter((item) => !unavailableKeys.has(item.key));

            if (form.items.length === 0) {
                form.items.push(createOrderItem());
            }

            form.clearErrors('items');
        }

        stocks.value = positiveStocks;
        form.warehouse_id = warehouseId;
    } catch {
        stockLoadError.value = true;
    } finally {
        stocksLoading.value = false;
    }
}

function addItem(): void {
    form.items.push(createOrderItem());
}

function removeItem(index: number): void {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
        form.clearErrors('items');
    }
}

async function loadData(): Promise<void> {
    isLoading.value = true;
    error.value = null;

    try {
        const [customersResponse, warehousesResponse, productsResponse] = await Promise.all([
            getCustomers({ is_active: 1, per_page: 100 }),
            getWarehouses({ is_active: 1, per_page: 100 }),
            getProducts({ is_active: 1, per_page: 100 }),
            catalog.load(),
        ]);

        customers.value = customersResponse.data;
        warehouses.value = warehousesResponse.data;
        products.value = productsResponse.data;
    } catch {
        error.value = 'loadError';
    } finally {
        isLoading.value = false;
    }
}

async function submit(): Promise<void> {
    if (
        isLoading.value ||
        error.value === 'loadError' ||
        form.processing ||
        hasMixedCurrencies.value ||
        hasInsufficientStock.value ||
        !form.warehouse_id
    ) {
        return;
    }

    error.value = null;

    form.transform((data) => ({
        ...data,
        comment: data.comment.trim() || null,
        items: data.items.map((item) => ({
            product_id: item.product_id,
            quantity: item.quantity,
        })),
    }));

    try {
        await form.post('/orders');

        await router.push({ name: 'orders' });
    } catch (exception: unknown) {
        if (!(exception instanceof ApiError && exception.status === 422 && exception.hasValidationErrors)) {
            error.value = 'saveError';
        }
    }
}

onMounted(loadData);
</script>

<template>
    <section class="mx-auto w-full max-w-4xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t('orders.creation') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('orders.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <Alert v-else-if="error === 'loadError'" variant="danger">
                {{ $t('orders.loadError') }}
            </Alert>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-6">
                    <div class="grid gap-5 md:grid-cols-2">
                        <Field for="customer_id" trans="fields.customer" required>
                            <Select v-model="form.customer_id" :placeholder="$t('fields.customer')">
                                <template #options>
                                    <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                        {{ customer.name }}
                                    </option>
                                </template>
                            </Select>
                        </Field>

                        <Field for="warehouse_id" trans="fields.warehouse" required>
                            <Select
                                :model-value="form.warehouse_id"
                                :placeholder="$t('fields.warehouse')"
                                :disabled="stocksLoading"
                                @update:model-value="
                                    changeWarehouse($event as number | null, (count) => $t('orders.warehouseChangeConfirm', { count }))
                                "
                            >
                                <template #options>
                                    <option v-for="warehouse in warehouses" :key="warehouse.id" :value="warehouse.id">
                                        {{ warehouse.code }} — {{ warehouse.name }}
                                    </option>
                                </template>
                            </Select>
                        </Field>

                        <Alert v-if="stockLoadError" variant="danger">
                            {{ $t('orders.stockLoadError') }}
                        </Alert>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-medium">
                                {{ $t('orders.items') }}
                            </h2>

                            <Button type="button" variant="secondary" scale="sm" @click="addItem">
                                {{ $t('orders.addItem') }}
                            </Button>
                        </div>

                        <div
                            v-for="(item, index) in form.items"
                            :key="item.key"
                            class="grid items-end gap-3 rounded-lg border border-gray-200 p-4 md:grid-cols-[minmax(0,1fr)_150px_auto]"
                        >
                            <Field :for="`items.${index}.product`" trans="fields.product" required>
                                <Select
                                    v-model="item.product_id"
                                    :placeholder="$t('fields.product')"
                                    :disabled="!form.warehouse_id || stocksLoading"
                                >
                                    <template #options>
                                        <option
                                            v-for="product in availableProducts"
                                            :key="product.id"
                                            :value="product.id"
                                            :disabled="
                                                form.items.some(
                                                    (other, otherIndex) => otherIndex !== index && other.product_id === product.id,
                                                )
                                            "
                                        >
                                            {{ product.sku }} — {{ product.name }} ({{ getAvailableQuantity(product.id) }})
                                        </option>
                                    </template>
                                </Select>
                            </Field>

                            <Field :for="`items.${index}.quantity`" trans="fields.quantity" required>
                                <Input
                                    v-model="item.quantity"
                                    type="number"
                                    :min="quantitySteps[index]"
                                    :max="getAvailableQuantity(item.product_id)"
                                    :step="quantitySteps[index]"
                                />
                            </Field>

                            <Button type="button" variant="danger" :disabled="form.items.length === 1" @click="removeItem(index)">
                                {{ $t('actions.delete') }}
                            </Button>

                            <p v-if="selectedProducts[index]" class="text-sm text-gray-500 md:col-span-3">
                                {{
                                    formatMoney(
                                        parseDecimal(selectedProducts[index]!.price) ?? 0n,
                                        catalog.currenciesById.get(selectedProducts[index]!.currency_id) ?? null,
                                    )
                                }}
                            </p>
                        </div>

                        <ul v-if="form.errors['items']" role="alert" class="text-sm text-red-600">
                            <li v-for="(item, index) in form.errors['items']" :key="index">
                                {{ item }}
                            </li>
                        </ul>

                        <Alert v-if="hasMixedCurrencies" variant="danger">
                            {{ $t('orders.mixedCurrenciesError') }}
                        </Alert>

                        <Alert v-if="hasInsufficientStock" variant="danger">
                            {{ $t('orders.insufficientStockError') }}
                        </Alert>

                        <div v-if="!hasMixedCurrencies" class="flex justify-end border-t border-gray-200 pt-4">
                            <div class="text-right">
                                <p class="text-sm text-gray-500">
                                    {{ $t('fields.totalAmount') }}
                                </p>

                                <p class="text-xl font-semibold">
                                    {{ totalAmount === null ? '—' : formatMoney(totalAmount, currency) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <Field for="comment" trans="fields.comment">
                        <Textarea v-model="form.comment" :rows="3" />
                    </Field>

                    <Alert v-if="error === 'saveError'" variant="danger">
                        {{ $t('orders.saveError') }}
                    </Alert>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" @click="router.push({ name: 'orders' })">
                            {{ $t('actions.cancel') }}
                        </Button>

                        <Button
                            type="submit"
                            :loading="form.processing"
                            :disabled="
                                form.processing ||
                                !form.warehouse_id ||
                                hasMixedCurrencies ||
                                hasInsufficientStock ||
                                form.items.some((item) => !item.product_id)
                            "
                        >
                            {{ $t('orders.create') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>
    </section>
</template>
