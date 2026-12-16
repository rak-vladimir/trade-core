<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

import { useFilter } from '@/composables/useFilter';
import { deleteWarehouse, getWarehouses } from '@/services/warehouse';
import { ApiError } from '@/services/api-errors';
import type { Warehouse } from '@/types/warehouse';

import { Pencil, Trash2 } from '@lucide/vue';
import Field from '@/components/form/Field.vue';
import Select from '@/components/form/Select.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/form/Input.vue';
import Pagination from '@/components/ui/Pagination.vue';
import FieldGroup from '@/components/form/FieldGroup.vue';

interface WarehouseFilters extends Record<string, unknown> {
    is_active: number | null;
}

const { t } = useI18n();

const warehouses = ref<Warehouse[]>([]);

const isLoading = ref(false);
const error = ref(false);
const actionError = ref('');
const processingWarehouseId = ref<number | null>(null);

let requestId = 0;

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<WarehouseFilters>({
    initialFilters: {
        is_active: 1,
    },
    initialSortBy: 'name',
    initialSortDirection: 'asc',
    onChange: (params) => void loadWarehouses(params),
});

async function loadWarehouses(params: Record<string, unknown>): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = false;

    try {
        const result = await getWarehouses(params);

        if (currentRequestId === requestId) {
            warehouses.value = result.data;
            pagination.value = result.meta;
        }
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

async function removeWarehouse(warehouse: Warehouse): Promise<void> {
    if (!window.confirm(t('warehouses.deleteConfirm', { name: warehouse.name }))) {
        return;
    }

    processingWarehouseId.value = warehouse.id;
    actionError.value = '';

    try {
        await deleteWarehouse(warehouse.id);
        await loadWarehouses(filter.queryParams);
    } catch (error: unknown) {
        actionError.value = error instanceof ApiError && error.status === 409 ? 'deleteConflict' : 'actionError';
    } finally {
        processingWarehouseId.value = null;
    }
}
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('warehouses.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('warehouses.description') }}
                </p>
            </div>

            <Button :to="{ name: 'warehouses.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <Field for="search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('warehouses.searchPlaceholder')" autocomplete="off" />
                </Field>

                <Field for="is_active" trans="fields.status">
                    <Select v-model="filter.filters.is_active">
                        <template #options>
                            <option :value="null">{{ $t('statuses.all') }}</option>
                            <option value="1">{{ $t('statuses.active') }}</option>
                            <option value="0">{{ $t('statuses.inactive') }}</option>
                        </template>
                    </Select>
                </Field>

                <FieldGroup>
                    <Field for="sort" trans="fields.sortBy" class="flex-1">
                        <Select v-model="filter.sortBy">
                            <template #options>
                                <option value="name">{{ $t('fields.name') }}</option>
                                <option value="code">{{ $t('fields.code') }}</option>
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
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t('warehouses.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <Alert v-if="actionError" variant="danger" class="m-4">
                    {{ $t(`warehouses.${actionError}`) }}
                </Alert>

                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.code') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.address') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                            <th class="w-1pct px-6 py-4 text-right">{{ $t('fields.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="warehouse in warehouses" :key="warehouse.id">
                            <td class="px-6 py-4 font-mono text-gray-600">
                                {{ warehouse.code }}
                            </td>

                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ warehouse.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ warehouse.address || '—' }}
                            </td>

                            <td class="px-6 py-4">
                                <Badge :variant="warehouse.is_active ? 'success' : 'danger'">
                                    {{ warehouse.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                                </Badge>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :to="{ name: 'warehouses.edit', params: { id: warehouse.id } }"
                                        :disabled="processingWarehouseId !== null"
                                        :aria-label="$t('actions.edit')"
                                        :title="$t('actions.edit')"
                                    >
                                        <Pencil :size="16" />
                                    </Button>

                                    <Button
                                        variant="danger"
                                        scale="sm"
                                        :disabled="processingWarehouseId !== null"
                                        :loading="processingWarehouseId === warehouse.id"
                                        :aria-label="$t('actions.delete')"
                                        :title="$t('actions.delete')"
                                        @click="removeWarehouse(warehouse)"
                                    >
                                        <Trash2 :size="16" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && warehouses.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('warehouses.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && warehouses.length === 0">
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
