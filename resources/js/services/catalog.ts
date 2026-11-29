import api from '@/services/api';
import type { Category, PaginatedResponse, Product } from '@/types/catalog';
import type { FilterParams } from '@/composables/useFilter';

export async function getProducts(params: FilterParams): Promise<PaginatedResponse<Product>> {
    const { data } = await api.get<PaginatedResponse<Product>>('/products', {
        params,
    });

    return data;
}

export async function getCategories(): Promise<Category[]> {
    const { data } = await api.get<{ data: Category[] }>('/categories');

    return data.data;
}
