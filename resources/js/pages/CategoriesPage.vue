<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

import { useFilter } from '@/composables/useFilter';
import { deleteCategory, getCategories, setCategoryActive } from '@/services/catalog';
import { ApiError } from '@/services/api-errors';
import type { Category } from '@/types/catalog';

import { Pencil, Trash2 } from '@lucide/vue';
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

    if (!isActive && !window.confirm(t('categories.deactivateConfirm'))) {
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
    if (!window.confirm(t('categories.deleteConfirm', { name: category.name }))) {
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
                    {{ $t('categories.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('categories.description') }}
                </p>
            </div>

            <Button :to="{ name: 'categories.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="space-y-3 p-3">
            <div class="grid gap-3 md:grid-cols-2">
                <Field for="category-search" trans="fields.search">
                    <Input v-model="filter.search" type="search" :placeholder="$t('categories.searchPlaceholder')" autocomplete="off" />
                </Field>

                <Field for="category-status" trans="fields.status">
                    <Select v-model="filter.filters.is_active">
                        <template #options>
                            <option :value="null">{{ $t('statuses.all') }}</option>
                            <option value="1">{{ $t('statuses.active') }}</option>
                            <option value="0">{{ $t('statuses.inactive') }}</option>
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
                {{ $t('categories.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <Alert v-if="actionError" variant="danger" class="m-4">
                    {{ $t(`categories.${actionError}`) }}
                </Alert>

                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.status') }}</th>
                            <th class="w-1pct px-6 py-4 text-right">{{ $t('fields.actions') }}</th>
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
                                        {{ category.is_active ? $t('statuses.active') : $t('statuses.inactive') }}
                                    </Badge>

                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :disabled="processingCategoryId !== null"
                                        :loading="processingCategoryId === category.id"
                                        @click="toggleCategoryActive(category)"
                                    >
                                        {{ category.is_active ? $t('actions.deactivate') : $t('actions.activate') }}
                                    </Button>
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        scale="sm"
                                        :to="{ name: 'categories.edit', params: { id: category.id } }"
                                        :disabled="processingCategoryId !== null"
                                        :aria-label="$t('actions.edit')"
                                        :title="$t('actions.edit')"
                                    >
                                        <Pencil :size="16" />
                                    </Button>

                                    <Button
                                        variant="danger"
                                        scale="sm"
                                        :disabled="processingCategoryId !== null"
                                        :loading="processingCategoryId === category.id"
                                        :aria-label="$t('actions.delete')"
                                        :title="$t('actions.delete')"
                                        @click="removeCategory(category)"
                                    >
                                        <Trash2 :size="16" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && categoryRows.length === 0">
                            <td colspan="3" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('categories.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && categoryRows.length === 0">
                            <td colspan="3" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('common.loading') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </section>
</template>
