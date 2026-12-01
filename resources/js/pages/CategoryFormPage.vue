<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import { useForm } from '@/composables/useForm';
import { getCategories, getCategory } from '@/services/catalog';
import type { Category, CategoryData } from '@/types/catalog';

import Field from '@/components/form/Field.vue';
import Form from '@/components/form/Form.vue';
import Input from '@/components/form/Input.vue';
import Select from '@/components/form/Select.vue';
import Textarea from '@/components/form/Textarea.vue';
import Toggle from '@/components/form/Toggle.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';

interface CategoryOption {
    id: number;
    name: string;
    depth: number;
    is_active: boolean;
}

const route = useRoute();
const router = useRouter();

const categoryId = computed(() => Number(route.params.id));
const isEdit = computed(() => route.name === 'categories.edit');

const isLoading = ref(true);
const isReady = ref(false);
const error = ref('');

const categories = ref<Category[]>([]);

const form = useForm<CategoryData>({
    parent_id: null,
    name: '',
    description: '',
    is_active: true,
});

function collectExcludedIds(items: Category[], targetId: number): Set<number> {
    const excluded = new Set<number>();

    function collectDescendants(category: Category): void {
        excluded.add(category.id);

        for (const child of category.children ?? []) {
            collectDescendants(child);
        }
    }

    function findTarget(itemsToSearch: Category[]): boolean {
        for (const category of itemsToSearch) {
            if (category.id === targetId) {
                collectDescendants(category);
                return true;
            }

            if (findTarget(category.children ?? [])) {
                return true;
            }
        }

        return false;
    }

    findTarget(items);

    return excluded;
}

const categoryOptions = computed<CategoryOption[]>(() => {
    const result: CategoryOption[] = [];
    const excludedIds = isEdit.value ? collectExcludedIds(categories.value, categoryId.value) : new Set<number>();

    function append(items: Category[], depth = 0): void {
        for (const category of items) {
            if (!excludedIds.has(category.id)) {
                result.push({
                    id: category.id,
                    name: category.name,
                    depth,
                    is_active: category.is_active,
                });

                append(category.children ?? [], depth + 1);
            }
        }
    }

    append(categories.value);

    return result;
});

async function loadData(): Promise<void> {
    isLoading.value = true;
    error.value = '';

    try {
        const [loadedCategories, category] = await Promise.all([getCategories(), isEdit.value ? getCategory(categoryId.value) : Promise.resolve(null)]);

        categories.value = loadedCategories;

        if (category) {
            Object.assign(form, {
                parent_id: category.parent_id,
                name: category.name,
                description: category.description ?? '',
                is_active: category.is_active,
            });

            form.defaults();
        }

        isReady.value = true;
    } catch {
        error.value = 'loadError';
    } finally {
        isLoading.value = false;
    }
}

async function submit(): Promise<void> {
    if (!isReady.value || form.processing) {
        return;
    }

    error.value = '';

    form.transform((data) => ({
        ...data,
        description: data.description?.trim() || null,
    }));

    try {
        if (isEdit.value) {
            await form.put(`/categories/${categoryId.value}`);
        } else {
            await form.post('/categories');
        }

        await router.push({ name: 'categories' });
    } catch {
        error.value = 'saveError';
    }
}

onMounted(loadData);
</script>

<template>
    <section class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">
                {{ $t(isEdit ? 'catalog.categories.edit' : 'catalog.categories.create') }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ $t('catalog.categories.formDescription') }}
            </p>
        </div>

        <Card>
            <div v-if="isLoading" class="py-8 text-center text-sm text-gray-500">
                {{ $t('common.loading') }}
            </div>

            <Alert v-else-if="error === 'loadError'" variant="danger">
                {{ $t('catalog.categories.loadError') }}
            </Alert>

            <Form v-else :form="form" @submit.prevent="submit">
                <div class="space-y-5">
                    <Field for="category-name" name="name" trans="catalog.categories.name" required>
                        <Input id="category-name" v-model="form.name" name="name" autocomplete="off" required />
                    </Field>

                    <Field for="category-parent" name="parent_id" trans="catalog.categories.parent">
                        <Select id="category-parent" v-model="form.parent_id" name="parent_id" :placeholder="$t('catalog.categories.rootCategory')">
                            <template #options>
                                <option :value="null">
                                    {{ $t('catalog.categories.rootCategory') }}
                                </option>

                                <option
                                    v-for="category in categoryOptions"
                                    :key="category.id"
                                    :value="category.id"
                                    :disabled="form.is_active && !category.is_active"
                                >
                                    {{ `${'— '.repeat(category.depth)}${category.name}` }}
                                </option>
                            </template>
                        </Select>
                    </Field>

                    <Field for="category-description" name="description" trans="catalog.categories.descriptionField">
                        <Textarea id="category-description" v-model="form.description" name="description" :rows="4" />
                    </Field>

                    <Field for="category-active" name="is_active" trans="catalog.categories.status">
                        <Toggle id="category-active" v-model="form.is_active" type="switch">
                            {{ $t('catalog.categories.active') }}
                        </Toggle>
                    </Field>

                    <Alert v-if="error === 'saveError'" variant="danger">
                        {{ $t('catalog.categories.saveError') }}
                    </Alert>

                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <Button variant="secondary" @click="router.push({ name: 'categories' })">
                            {{ $t('actions.cancel') }}
                        </Button>

                        <Button type="submit" :loading="form.processing" :disabled="!isReady || form.processing">
                            {{ $t('actions.save') }}
                        </Button>
                    </div>
                </div>
            </Form>
        </Card>
    </section>
</template>
