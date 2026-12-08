import api from '@/services/api';
import type { Category, Currency, PaginatedResponse, Product, Unit } from '@/types/catalog';
import type { FilterParams } from '@/composables/useFilter';

/* Products */

export async function getProducts(params: FilterParams): Promise<PaginatedResponse<Product>> {
    const { data } = await api.get<PaginatedResponse<Product>>('/products', {
        params,
    });

    return data;
}

export async function getProduct(id: number): Promise<Product> {
    const { data } = await api.get<{ data: Product }>(`/products/${id}`);

    return data.data;
}

/* Units */

export async function getUnits(): Promise<Unit[]> {
    const { data } = await api.get<{ data: Unit[] }>('/units');

    return data.data;
}

/* Currencies */

export async function getCurrencies(): Promise<Currency[]> {
    const { data } = await api.get<{ data: Currency[] }>('/currencies');

    return data.data;
}

/* Categories */

export async function getCategories(params: FilterParams = {}): Promise<Category[]> {
    const { data } = await api.get<{ data: Category[] }>('/categories', {
        params,
    });

    return data.data;
}

export async function getCategory(id: number): Promise<Category> {
    const { data } = await api.get<{ data: Category }>(`/categories/${id}`);

    return data.data;
}

export async function deleteCategory(id: number): Promise<void> {
    await api.delete(`/categories/${id}`);
}

export async function setCategoryActive(id: number, isActive: boolean): Promise<Category> {
    const { data } = await api.patch<{ data: Category }>(`/categories/${id}`, {
        is_active: isActive,
    });

    return data.data;
}
