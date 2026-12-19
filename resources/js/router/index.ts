import { createRouter, createWebHistory } from 'vue-router';

import { useAuthStore } from '@/stores/auth';

const router = createRouter({
    history: createWebHistory(),

    routes: [
        {
            path: '/',
            name: 'dashboard',
            component: () => import('@/pages/DashboardPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/login',
            name: 'login',
            component: () => import('@/pages/LoginPage.vue'),
            meta: { guestOnly: true },
        },

        // Profile
        {
            path: '/profile',
            name: 'profile',
            component: () => import('@/pages/ProfilePage.vue'),
            meta: { requiresAuth: true },
        },

        // Users
        {
            path: '/users',
            meta: { requiresAuth: true, requiresAdmin: true },
            children: [
                {
                    path: '',
                    name: 'users',
                    component: () => import('@/pages/UsersPage.vue'),
                },
                {
                    path: 'create',
                    name: 'users.create',
                    component: () => import('@/pages/UserFormPage.vue'),
                },
            ],
        },

        // Sales
        {
            path: '/orders',
            meta: { requiresAuth: true, menuGroup: 'sales' },
            children: [
                {
                    path: '',
                    name: 'orders',
                    component: () => import('@/pages/OrdersPage.vue'),
                },
                {
                    path: 'create',
                    name: 'orders.create',
                    component: () => import('@/pages/OrderFormPage.vue'),
                },
                {
                    path: ':id',
                    name: 'orders.show',
                    component: () => import('@/pages/OrderDetailsPage.vue'),
                },
            ],
        },
        {
            path: '/customers',
            meta: { requiresAuth: true, menuGroup: 'sales' },
            children: [
                {
                    path: '',
                    name: 'customers',
                    component: () => import('@/pages/CustomersPage.vue'),
                },
                {
                    path: 'create',
                    name: 'customers.create',
                    component: () => import('@/pages/CustomerFormPage.vue'),
                },
                {
                    path: ':id/edit',
                    name: 'customers.edit',
                    component: () => import('@/pages/CustomerFormPage.vue'),
                },
            ],
        },

        // Inventory
        {
            path: '/warehouses',
            meta: { requiresAuth: true, menuGroup: 'inventory' },
            children: [
                {
                    path: '',
                    name: 'warehouses',
                    component: () => import('@/pages/WarehousesPage.vue'),
                },
                {
                    path: 'create',
                    name: 'warehouses.create',
                    component: () => import('@/pages/WarehouseFormPage.vue'),
                },
                {
                    path: ':id/edit',
                    name: 'warehouses.edit',
                    component: () => import('@/pages/WarehouseFormPage.vue'),
                },
            ],
        },
        {
            path: '/stocks',
            name: 'stocks',
            component: () => import('@/pages/StocksPage.vue'),
            meta: { requiresAuth: true, menuGroup: 'inventory' },
        },
        {
            path: '/stock-movements',
            name: 'stock-movements',
            component: () => import('@/pages/StockMovementsPage.vue'),
            meta: { requiresAuth: true, menuGroup: 'inventory' },
        },

        // Catalog
        {
            path: '/products',
            meta: { requiresAuth: true, menuGroup: 'catalog' },
            children: [
                {
                    path: '',
                    name: 'products',
                    component: () => import('@/pages/ProductsPage.vue'),
                },
                {
                    path: 'create',
                    name: 'products.create',
                    component: () => import('@/pages/ProductFormPage.vue'),
                },
                {
                    path: ':id/edit',
                    name: 'products.edit',
                    component: () => import('@/pages/ProductFormPage.vue'),
                },
            ],
        },
        {
            path: '/categories',
            meta: { requiresAuth: true, menuGroup: 'catalog' },
            children: [
                {
                    path: '',
                    name: 'categories',
                    component: () => import('@/pages/CategoriesPage.vue'),
                },
                {
                    path: 'create',
                    name: 'categories.create',
                    component: () => import('@/pages/CategoryFormPage.vue'),
                },
                {
                    path: ':id/edit',
                    name: 'categories.edit',
                    component: () => import('@/pages/CategoryFormPage.vue'),
                },
            ],
        },

        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: () => import('@/pages/NotFoundPage.vue'),
        },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.isInitialized) {
        try {
            await auth.fetchUser();
        } catch {
            return {
                name: 'login',
                query: { redirect: to.fullPath, authCheckFailed: '1' },
            };
        }
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return {
            name: 'login',
            query: { redirect: to.fullPath },
        };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    if (to.meta.requiresAdmin && auth.user?.role !== 'admin') {
        return { name: 'dashboard' };
    }

    return true;
});

export default router;
