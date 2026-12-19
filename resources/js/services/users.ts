import api from '@/services/api';

import type { FilterParams } from '@/composables/useFilter';
import type { PaginatedResponse } from '@/types/catalog';
import type { User, UserRole } from '@/types/users';

export async function getUsers(params: FilterParams = {}): Promise<PaginatedResponse<User>> {
    const { data } = await api.get<PaginatedResponse<User>>('/users', {
        params,
    });

    return data;
}

export async function updateUserRole(userId: number, role: UserRole): Promise<void> {
    await api.patch(`/users/${userId}/role`, { role });
}
