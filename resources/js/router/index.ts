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
        {
            path: '/warehouses',
            name: 'warehouses',
            component: () => import('@/pages/WarehousesPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/warehouses/create',
            name: 'warehouses.create',
            component: () => import('@/pages/WarehouseFormPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/warehouses/:id/edit',
            name: 'warehouses.edit',
            component: () => import('@/pages/WarehouseFormPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: () => import('@/pages/NotFoundPage.vue'),
        },
        {
            path: '/products',
            name: 'products',
            component: () => import('@/pages/ProductsPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/products/create',
            name: 'products.create',
            component: () => import('@/pages/ProductFormPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/products/:id/edit',
            name: 'products.edit',
            component: () => import('@/pages/ProductFormPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/categories',
            name: 'categories',
            component: () => import('@/pages/CategoriesPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/categories/create',
            name: 'categories.create',
            component: () => import('@/pages/CategoryFormPage.vue'),
            meta: { requiresAuth: true },
        },
        {
            path: '/categories/:id/edit',
            name: 'categories.edit',
            component: () => import('@/pages/CategoryFormPage.vue'),
            meta: { requiresAuth: true },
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

    return true;
});

export default router;
