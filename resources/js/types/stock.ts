import type { Product } from '@/types/catalog';
import type { Warehouse } from '@/types/warehouse';

export interface Stock {
    id: number;
    warehouse: Warehouse;
    product: Product;
    quantity: string;
    created_at: string;
    updated_at: string;
}

export type StockMovementType = 'receipt' | 'write_off' | 'transfer';

export interface StockMovement {
    id: number;
    type: StockMovementType;
    quantity: string;
    product: Product;
    from_warehouse: Warehouse | null;
    to_warehouse: Warehouse | null;
    reference: string | null;
    comment: string | null;
    user: {
        id: number;
        name: string;
    } | null;
    created_at: string;
}

export interface StockMovementData {
    product_id: number;
    quantity: string;
    reference?: string | null;
    comment?: string | null;
}

export interface StockReceiptData extends StockMovementData {
    to_warehouse_id: number;
}

export interface StockWriteOffData extends StockMovementData {
    from_warehouse_id: number;
}

export interface StockTransferData extends StockMovementData {
    from_warehouse_id: number;
    to_warehouse_id: number;
}
