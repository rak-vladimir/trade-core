import api from '@/services/api';
import type { FilterParams } from '@/composables/useFilter';
import type { PaginatedResponse } from '@/types/catalog';
import type { Stock, StockMovement, StockReceiptData, StockTransferData, StockWriteOffData } from '@/types/stock';

/* Stocks */

export async function getStocks(params: FilterParams = {}): Promise<PaginatedResponse<Stock>> {
    const { data } = await api.get<PaginatedResponse<Stock>>('/stocks', {
        params,
    });

    return data;
}

/* Stock movements */

export async function getStockMovements(params: FilterParams = {}): Promise<PaginatedResponse<StockMovement>> {
    const { data } = await api.get<PaginatedResponse<StockMovement>>('/stock-movements', {
        params,
    });

    return data;
}

export async function createStockReceipt(payload: StockReceiptData): Promise<StockMovement> {
    const { data } = await api.post<{ data: StockMovement }>('/stock-movements/receipts', payload);

    return data.data;
}

export async function createStockWriteOff(payload: StockWriteOffData): Promise<StockMovement> {
    const { data } = await api.post<{ data: StockMovement }>('/stock-movements/write-offs', payload);

    return data.data;
}

export async function createStockTransfer(payload: StockTransferData): Promise<StockMovement> {
    const { data } = await api.post<{ data: StockMovement }>('/stock-movements/transfers', payload);

    return data.data;
}
