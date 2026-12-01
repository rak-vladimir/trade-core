<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

import { useFilter } from '@/composables/useFilter';
import { deleteCategory, getCategories, setCategoryActive } from '@/services/catalog';
import { ApiError } from '@/services/api-errors';
import type { Category } from '@/types/catalog';

import Field from '@/components/form/Field.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface CategoryFilters extends Record<string, unknown> {
    is_active: string | null;
}

interface CategoryRow {
    category: Category;
    depth: number;
}

const { t } = useI18n();

const categories = ref<Category[]>([]);
const isLoading = ref(false);
const error = ref(false);
const actionError = ref('');
const processingCategoryId = ref<number | null>(null);

let requestId = 0;

const filter = useFilter<CategoryFilters>({
    initialFilters: {
        is_active: null,
    },
    onChange: (params) => void loadCategories(params),
});

const categoryRows = computed(() => {
    const rows: CategoryRow[] = [];

    function append(items: Category[], depth = 0): void {
        for (const category of items) {
            rows.push({
                category,
                depth,
            });

            append(category.children ?? [], depth + 1);
        }
    }

    append(categories.value);

    return rows;
});

async function loadCategories(params: Record<string, unknown>): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = false;

    try {
        const result = await getCategories(params);

        if (currentRequestId === requestId) {
            categories.value = result;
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

async function toggleCategoryActive(category: Category): Promise<void> {
    const isActive = !category.is_active;

    if (!isActive && !window.confirm(t('catalog.categories.deactivateConfirm'))) {
        return;
    }

    processingCategoryId.value = category.id;
    actionError.value = '';

    try {
        await setCategoryActive(category.id, isActive);
        await loadCategories(filter.queryParams);
    } catch {
        actionError.value = 'actionError';
    } finally {
        processingCategoryId.value = null;
    }
}

async function removeCategory(category: Category): Promise<void> {
    if (!window.confirm(t('catalog.categories.deleteConfirm', { name: category.name }))) {
        return;
    }

    processingCategoryId.value = category.id;
    actionError.value = '';

    try {
        await deleteCategory(category.id);
        await loadCategories(filter.queryParams);
    } catch (error: unknown) {
        actionError.value = error instanceof ApiError && error.status === 409 ? 'deleteConflict' : 'actionError';
    } finally {
        processingCategoryId.value = null;
    }
}
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('catalog.categories.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('catalog.categories.description') }}
                </p>
            </div>

            <Button :to="{ name: 'categories.create' }">
                {{ $t('catalog.categories.create') }}
            </Button>
        </div>

        <Card class="space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <Field for="category-search" trans="catalog.categories.search">
                    <Input
                        id="category-search"
                        v-model="filter.search"
                        type="search"
                        :placeholder="$t('catalog.categories.searchPlaceholder')"
                        autocomplete="off"
                    />
                </Field>

                <Field for="category-status" trans="catalog.categories.status">
                    <Select id="category-status" v-model="filter.filters.is_active">
                        <template #options>
                            <option :value="null">{{ $t('catalog.categories.allStatuses') }}</option>
                            <option value="1">{{ $t('catalog.categories.active') }}</option>
                            <option value="0">{{ $t('catalog.categories.inactive') }}</option>
                        </template>
                    </Select>
                </Field>
            </div>

            <div class="flex justify-end">
                <Button variant="secondary" scale="sm" @click="filter.reset()">
                    {{ $t('actions.reset') }}
                </Button>
            </div>
        </Card>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t('catalog.categories.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <Alert v-if="actionError" variant="danger" class="m-4">
                    {{ $t(`catalog.categories.${actionError}`) }}
                </Alert>

                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('catalog.categories.name') }}</th>
                            <th class="px-6 py-4">{{ $t('catalog.categories.status') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('actions.edit') }}</th>
                            <th class="px-6 py-4 text-right">{{ $t('actions.delete') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="{ category, depth } in categoryRows" :key="category.id">
                            <td class="px-6 py-4 font-medium text-gray-900">
                                <span :style="{ paddingLeft: `${depth * 24}px` }">
                                    {{ category.name }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <Badge :variant="category.is_active ? 'success' : 'danger'">
                                        {{ category.is_active ? $t('catalog.categories.active') : $t('catalog.categories.inactive') }}
                                    </Badge>

                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :disabled="processingCategoryId !== null"
                                        :loading="processingCategoryId === category.id"
                                        @click="toggleCategoryActive(category)"
                                    >
                                        {{ category.is_active ? $t('catalog.categories.deactivate') : $t('catalog.categories.activate') }}
                                    </Button>
                                </div>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <Button
                                    variant="secondary"
                                    scale="sm"
                                    :to="{ name: 'categories.edit', params: { id: category.id } }"
                                    :disabled="processingCategoryId !== null"
                                >
                                    {{ $t('actions.edit') }}
                                </Button>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <Button
                                    variant="danger"
                                    scale="sm"
                                    :disabled="processingCategoryId !== null"
                                    :loading="processingCategoryId === category.id"
                                    @click="removeCategory(category)"
                                >
                                    {{ $t('actions.delete') }}
                                </Button>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && categoryRows.length === 0">
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('catalog.categories.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && categoryRows.length === 0">
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('common.loading') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </section>
</template>
