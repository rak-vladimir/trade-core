export interface Customer {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
    created_at: string;
    updated_at: string;
}

export interface CustomerData {
    name: string;
    email: string;
    phone: string;
    address: string;
    notes: string;
    is_active: boolean;
}

export type OrderStatus = 'confirmed' | 'shipped' | 'cancelled';

export interface OrderItem {
    id: number;
    product: {
        id: number;
        sku: string;
        name: string;
    };
    quantity: string;
    unit_price: string;
    total_price: string;
}

export interface Order {
    id: number;
    number: string;
    status: OrderStatus;
    total_amount: string;
    comment: string | null;
    customer: {
        id: number;
        name: string;
    };
    currency: {
        id: number;
        code: string;
    };
    warehouse: {
        id: number;
        code: string;
        name: string;
    };
    user: {
        id: number;
        name: string;
    };
    items: OrderItem[];
    created_at: string;
    updated_at: string;
}
