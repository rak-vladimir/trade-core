<script setup lang="ts">
import { ref } from 'vue';

import { useFilter } from '@/composables/useFilter';
import { getUsers } from '@/services/users';
import type { User } from '@/types/users';
import { formatDate } from '@/utils/date';

import Pagination from '@/components/ui/Pagination.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';

const users = ref<User[]>([]);
const isLoading = ref(false);
const error = ref(false);

let requestId = 0;

const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});

const filter = useFilter({
    onChange: (params) => void loadUsers(params),
});

async function loadUsers(params: Record<string, unknown>): Promise<void> {
    const currentRequestId = ++requestId;

    isLoading.value = true;
    error.value = false;

    try {
        const result = await getUsers(params);

        if (currentRequestId === requestId) {
            users.value = result.data;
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
</script>

<template>
    <section class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold">
                    {{ $t('users.title') }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $t('users.description') }}
                </p>
            </div>

            <Button :to="{ name: 'users.create' }">
                {{ $t('actions.create') }}
            </Button>
        </div>

        <Card class="overflow-hidden !p-0">
            <Alert v-if="error" variant="danger" class="m-4">
                {{ $t('users.loadError') }}
            </Alert>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ $t('fields.name') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.email') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.role') }}</th>
                            <th class="px-6 py-4">{{ $t('fields.createdAt') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="user in users" :key="user.id">
                            <td class="px-6 py-4 font-medium text-gray-900">
                                {{ user.name }}
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ user.email }}
                            </td>

                            <td class="px-6 py-4">
                                <Badge :variant="user.role === 'admin' ? 'primary' : 'success'">
                                    {{ $t(`users.roles.${user.role}`) }}
                                </Badge>
                            </td>

                            <td class="px-6 py-4 text-gray-600">
                                {{ formatDate(user.created_at) }}
                            </td>
                        </tr>

                        <tr v-if="!isLoading && users.length === 0">
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                {{ $t('users.empty') }}
                            </td>
                        </tr>

                        <tr v-if="isLoading && users.length === 0">
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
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
