<script setup lang="ts">
import i18n from '@/i18n';
import { computed, onMounted, ref } from 'vue';

import type { FilterParams } from '@/composables/useFilter';
import { useFilter } from '@/composables/useFilter';
import type { Product, Unit } from '@/types/catalog';
import type { StockMovement, StockMovementType } from '@/types/stock';
import type { Warehouse } from '@/types/warehouse';
import type { FormValue } from '@/types/ui';

import { ApiError } from '@/services/api-errors';
import { useForm } from '@/composables/useForm';
import { getProducts, getUnits } from '@/services/catalog';
import { getStockMovements } from '@/services/stock';
import { getWarehouses } from '@/services/warehouse';
import { formatQuantity, getQuantityStep } from '@/utils/quantity';

import Form from '@/components/form/Form.vue';
import Field from '@/components/form/Field.vue';
import Select from '@/components/form/Select.vue';
import Input from '@/components/form/Input.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';
import Textarea from '@/components/form/Textarea.vue';

interface StockMovementFilters extends Record<string, unknown> {
    type: StockMovementType | null;
    warehouse_id: number | null;
    product_id: number | null;
    date_from: string;
    date_to: string;
}

interface StockOperationForm {
    operation: StockMovementType;
    product_id: number | null;
    quantity: string;
    from_warehouse_id: number | null;
    to_warehouse_id: number | null;
    reference: string;
    comment: string;
}

let requestId = 0;

const operationTypes: StockMovementType[] = ['receipt', 'write_off', 'transfer'];
const movements = ref<StockMovement[]>([]);
const warehouses = ref<Warehouse[]>([]);
const products = ref<Product[]>([]);
const units = ref<Unit[]>([]);
const isLoading = ref(false);
const error = ref('');
const filtersError = ref('');
const isFiltersLoading = ref(true);
const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const quantityStep = computed(() => {
    const product = products.value.find(({ id }) => id === form.product_id);
    const unit = units.value.find(({ id }) => id === product?.unit_id);

    return unit ? getQuantityStep(unit.decimal_places) : 'any';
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

const form = useForm<StockOperationForm>({
    operation: 'receipt',
    product_id: null,
    quantity: '',
    from_warehouse_id: null,
    to_warehouse_id: null,
    reference: '',
    comment: '',
});

const saveError = ref(false);

const operationEndpoints: Record<StockMovementType, string> = {
    receipt: '/stock-movements/receipts',
    write_off: '/stock-movements/write-offs',
    transfer: '/stock-movements/transfers',
};

const requiredFields = computed(() => {
    switch (form.operation) {
        case 'receipt':
            return ['product_id', 'quantity', 'to_warehouse_id'] as const;

        case 'write_off':
            return ['product_id', 'quantity', 'from_warehouse_id'] as const;

        case 'transfer':
            return ['product_id', 'quantity', 'from_warehouse_id', 'to_warehouse_id'] as const;

        default:
            throw new Error(`Unsupported stock movement type: ${form.operation}`);
    }
});

async function submitOperation(): Promise<void> {
    if (form.processing) {
        return;
    }

    saveError.value = false;

    const operation = form.operation;

    form.transform((data) => {
        const common = {
            product_id: data.product_id,
            quantity: data.quantity,
            reference: data.reference.trim() || null,
            comment: data.comment.trim() || null,
        };

        if (operation === 'receipt') {
            return {
                ...common,
                to_warehouse_id: data.to_warehouse_id,
            };
        }

        if (operation === 'write_off') {
            return {
                ...common,
                from_warehouse_id: data.from_warehouse_id,
            };
        }

        return {
            ...common,
            from_warehouse_id: data.from_warehouse_id,
            to_warehouse_id: data.to_warehouse_id,
        };
    });

    try {
        await form.post(operationEndpoints[operation], {
            onSuccess: async () => {
                Object.assign(form, {
                    product_id: null,
                    quantity: '',
                    from_warehouse_id: null,
                    to_warehouse_id: null,
                    reference: '',
                    comment: '',
                });

                form.defaults();

                const { date_from, date_to, ...params } = filter.queryParams;

                await loadMovements({
                    ...params,
                    ...(date_from ? { date_from } : {}),
                    ...(date_to ? { date_to } : {}),
                });
            },
        });
    } catch (error: unknown) {
        if (!(error instanceof ApiError && error.status === 422 && error.hasValidationErrors)) {
            saveError.value = true;
        }
    }
}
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
        const [warehouseResponse, productResponse, loadedUnits] = await Promise.all([
            getWarehouses({ per_page: 100, sort: 'name', direction: 'asc' }),
            getProducts({ per_page: 100, sort: 'name', direction: 'asc' }),
            getUnits(),
        ]);

        warehouses.value = warehouseResponse.data;
        products.value = productResponse.data;
        units.value = loadedUnits;
    } catch {
        filtersError.value = 'filtersLoadError';
    } finally {
        isFiltersLoading.value = false;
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

function setSourceWarehouse(value: FormValue | undefined): void {
    const warehouseId = typeof value === 'number' ? value : null;

    form.from_warehouse_id = warehouseId;

    if (form.to_warehouse_id === warehouseId) {
        form.to_warehouse_id = null;
    }

    form.clearErrors('from_warehouse_id', 'to_warehouse_id');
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

        <Card>
            <Form :form="form" @submit.prevent="submitOperation">
                <fieldset :disabled="form.processing" class="space-y-5 disabled:opacity-60">
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="type in operationTypes"
                            :key="type"
                            :variant="form.operation === type ? 'primary' : 'secondary'"
                            @click="
                                form.operation = type;
                                form.clearErrors();
                            "
                        >
                            {{ $t(`stockMovements.types.${type}`) }}
                        </Button>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <Field for="product_id" trans="fields.product" required>
                            <Select v-model="form.product_id" :placeholder="$t('fields.product')" required>
                                <template #options>
                                    <option
                                        v-for="product in products"
                                        :key="product.id"
                                        :value="product.id"
                                        :disabled="!product.is_active"
                                    >
                                        {{ product.name }} ({{ product.sku }})
                                    </option>
                                </template>
                            </Select>
                        </Field>

                        <Field for="quantity" trans="fields.quantity" required>
                            <Input
                                v-model="form.quantity"
                                type="number"
                                :min="quantityStep === 'any' ? 0.0001 : quantityStep"
                                :step="quantityStep"
                                required
                            />
                        </Field>

                        <Field v-if="form.operation !== 'receipt'" for="from_warehouse_id" trans="stockMovements.fromWarehouse" required>
                            <Select
                                :model-value="form.from_warehouse_id"
                                :placeholder="$t('fields.warehouse')"
                                required
                                @update:model-value="setSourceWarehouse"
                            >
                                <template #options>
                                    <option
                                        v-for="warehouse in warehouses"
                                        :key="warehouse.id"
                                        :value="warehouse.id"
                                        :disabled="!warehouse.is_active"
                                    >
                                        {{ warehouse.name }} ({{ warehouse.code }})
                                    </option>
                                </template>
                            </Select>
                        </Field>

                        <Field v-if="form.operation !== 'write_off'" for="to_warehouse_id" trans="stockMovements.toWarehouse" required>
                            <Select v-model="form.to_warehouse_id" :placeholder="$t('fields.warehouse')" required>
                                <template #options>
                                    <option
                                        v-for="warehouse in warehouses"
                                        :key="warehouse.id"
                                        :value="warehouse.id"
                                        :disabled="
                                            !warehouse.is_active ||
                                            (form.operation === 'transfer' && warehouse.id === form.from_warehouse_id)
                                        "
                                    >
                                        {{ warehouse.name }} ({{ warehouse.code }})
                                    </option>
                                </template>
                            </Select>
                        </Field>

                        <Field for="reference" trans="fields.reference">
                            <Input v-model.trim="form.reference" />
                        </Field>

                        <Field for="comment" trans="fields.comment">
                            <Textarea v-model.trim="form.comment" rows="1" />
                        </Field>
                    </div>

                    <Alert v-if="saveError" variant="danger">
                        {{ $t('stockMovements.saveError') }}
                    </Alert>

                    <div class="flex justify-end border-t border-gray-200 pt-4">
                        <Button
                            type="submit"
                            :loading="form.processing"
                            :disabled="!form.filled(...requiredFields) || isFiltersLoading || !!filtersError"
                        >
                            {{ $t('stockMovements.createMovement') }}
                        </Button>
                    </div>
                </fieldset>
            </Form>
        </Card>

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
