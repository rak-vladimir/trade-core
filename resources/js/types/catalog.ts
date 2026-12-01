export interface PaginatedResponse<T> {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

export interface Category {
    id: number;
    parent_id: number | null;
    name: string;
    description: string | null;
    is_active: boolean;
    children?: Category[];
}

export interface CategoryData {
    parent_id: number | null;
    name: string;
    description: string | null;
    is_active: boolean;
}

export interface Product {
    id: number;
    sku: string;
    name: string;
    description: string | null;
    price: string;
    is_active: boolean;
    category: Category;
    unit: {
        id: number;
        code: string;
        decimal_places: number;
    };
    currency: {
        id: number;
        code: string;
        name: string;
        symbol: string;
        decimal_places: number;
    };
    created_at: string;
}

export interface Unit {
    id: number;
    code: string;
    decimal_places: number;
}

export interface Currency {
    id: number;
    code: string;
    name: string;
    symbol: string;
    decimal_places: number;
}
