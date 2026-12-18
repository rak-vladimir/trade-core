import type { FilterParams } from '@/composables/useFilter';
import api from '@/services/api';
import type { PaginatedResponse } from '@/types/catalog';
import type { User } from '@/types/users';

export async function getUsers(params: FilterParams = {}): Promise<PaginatedResponse<User>> {
    const { data } = await api.get<PaginatedResponse<User>>('/users', {
        params,
    });

    return data;
}
