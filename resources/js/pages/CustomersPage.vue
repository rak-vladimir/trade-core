<script setup lang="ts">
import { ref } from 'vue';

import { useFilter } from '@/composables/useFilter';
import { getCustomers, setCustomerActive } from '@/services/sales';
import type { Customer } from '@/types/sales';

import { Pencil } from '@lucide/vue';
import Field from '@/components/form/Field.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Pagination from '@/components/ui/Pagination.vue';
import FieldGroup from '@/components/form/FieldGroup.vue';

interface CustomerFilters extends Record<string, unknown> {
    is_active: string | null;
}

const customers = ref<Customer[]>([]);

const isLoading = ref(false);
const error = ref(false);
const actionError = ref('');
const processingCustomerId = ref<number | null>(null);

let requestId = 0;

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter<CustomerFilters>({
    initialFilters: {
        is_active: null,
    },
    initialSortBy: 'name',
    initialSortDirection: 'asc',
    onChange: (params) => void loadCustomers(params),
});

async function loadCustomers(params: Record<string, unknown>): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = false;

    try {
        const result = await getCustomers(params);

        if (currentRequestId === requestId) {
            customers.value = result.data;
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

async function toggleCustomerActive(customer: Customer): Promise<void> {
    processingCustomerId.value = customer.id;
    actionError.value = '';

    try {
        await setCustomerActive(customer.id, !customer.is_active);
        await loadCustomers(filter.queryParams);
    } catch {
        actionError.value = 'actionError';
    } finally {
        processingCustomerId.value = null;
    }
}
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('customers.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('customers.description') }}
                </p>
            </div>

            <Button :to="{ name: 'customers.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <Field for="search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('customers.searchPlaceholder')" autocomplete="off" />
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

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t('customers.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <Alert v-if="actionError" variant="danger" class="m-4">
                    {{ $t(`customers.${actionError}`) }}
                </Alert>

                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.email') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.phone') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                            <th class="w-1pct px-6 py-4 text-right">{{ $t('fields.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="customer in customers" :key="customer.id">
                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ customer.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ customer.email || '—' }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ customer.phone || '—' }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <Badge :variant="customer.is_active ? 'success' : 'danger'">
                                        {{ customer.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                                    </Badge>

                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :disabled="processingCustomerId !== null"
                                        :loading="processingCustomerId === customer.id"
                                        @click="toggleCustomerActive(customer)"
                                    >
                                        {{ customer.is_active ? $t('actions.deactivate') : $t('actions.activate') }}
                                    </Button>
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :to="{ name: 'customers.edit', params: { id: customer.id } }"
                                        :disabled="processingCustomerId !== null"
                                        :aria-label="$t('actions.edit')"
                                        :title="$t('actions.edit')"
                                    >
                                        <Pencil :size="16" :stroke-width="1.8" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && customers.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('customers.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && customers.length === 0">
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
