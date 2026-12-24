import type { Product, Unit } from '@/types/catalog';
import type { Warehouse } from '@/types/warehouse';

export type StockWarehouse = Pick<Warehouse, 'id' | 'code' | 'name'>;

export type StockUnit = Pick<Unit, 'id' | 'code' | 'decimal_places'>;

export type StockProduct = Pick<Product, 'id' | 'sku' | 'name' | 'unit_id'> & {
    unit: StockUnit;
};

export interface Stock {
    id: number;
    warehouse: StockWarehouse;
    product: StockProduct;
    quantity: string;
    reserved_quantity: string;
    available_quantity: string;
    created_at: string;
    updated_at: string;
}

export type StockMovementType = 'receipt' | 'write_off' | 'transfer';

export interface StockMovement {
    id: number;
    type: StockMovementType;
    quantity: string;
    product: StockProduct;
    from_warehouse: StockWarehouse | null;
    to_warehouse: StockWarehouse | null;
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
