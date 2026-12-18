import api from '@/services/api';
import type { Warehouse } from '@/types/warehouse';
import type { FilterParams } from '@/composables/useFilter';
import { PaginatedResponse } from '@/types/catalog';

/* Warehouses */

export async function getWarehouses(params: FilterParams = {}): Promise<PaginatedResponse<Warehouse>> {
    const { data } = await api.get<PaginatedResponse<Warehouse>>('/warehouses', {
        params,
    });

    return data;
}

export async function getWarehouse(id: number): Promise<Warehouse> {
    const { data } = await api.get<{ data: Warehouse }>(`/warehouses/${id}`);

    return data.data;
}

export async function deleteWarehouse(id: number): Promise<void> {
    await api.delete(`/warehouses/${id}`);
}

export async function setWarehouseActive(id: number, isActive: boolean): Promise<Warehouse> {
    const { data } = await api.patch<{ data: Warehouse }>(`/warehouses/${id}`, {
        is_active: isActive,
    });

    return data.data;
}
