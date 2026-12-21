import api from '@/services/api';
import type { FilterParams } from '@/composables/useFilter';
import type { PaginatedResponse } from '@/types/catalog';
import type { Customer, Order } from '@/types/sales';

/* Customers */

export async function getCustomers(params: FilterParams = {}): Promise<PaginatedResponse<Customer>> {
    const { data } = await api.get<PaginatedResponse<Customer>>('/customers', {
        params,
    });

    return data;
}

export async function getCustomer(id: number): Promise<Customer> {
    const { data } = await api.get<{ data: Customer }>(`/customers/${id}`);

    return data.data;
}

export async function setCustomerActive(id: number, isActive: boolean): Promise<Customer> {
    const { data } = await api.patch<{ data: Customer }>(`/customers/${id}`, {
        is_active: isActive,
    });

    return data.data;
}

/* Orders */

export async function getOrders(params: FilterParams = {}): Promise<PaginatedResponse<Order>> {
    const { data } = await api.get<PaginatedResponse<Order>>('/orders', {
        params,
    });

    return data;
}

export async function getOrder(id: number): Promise<Order> {
    const { data } = await api.get<{ data: Order }>(`/orders/${id}`);

    return data.data;
}

export async function shipOrder(id: number): Promise<Order> {
    const { data } = await api.post<{ data: Order }>(`/orders/${id}/ship`);

    return data.data;
}

export async function confirmOrder(id: number): Promise<Order> {
    const { data } = await api.post<{ data: Order }>(`/orders/${id}/confirm`);

    return data.data;
}

export async function cancelOrder(id: number): Promise<Order> {
    const { data } = await api.post<{ data: Order }>(`/orders/${id}/cancel`);

    return data.data;
}
