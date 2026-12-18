import type { Order, OrderStatus } from '@/types/sales';
import type { StockMovement } from '@/types/stock';

export interface DashboardCounts {
    products: number;
    customers: number;
    warehouses: number;
    orders: number;
}

export interface DashboardSales {
    currency_id: number;
    currency_code: string;
    currency_symbol: string;
    currency_decimal_places: number;
    total_amount: string;
}

export interface DashboardData {
    counts: DashboardCounts;
    orders_by_status: Record<OrderStatus, number>;
    sales: DashboardSales[];
    latest_orders: Order[];
    latest_stock_movements: StockMovement[];
}
