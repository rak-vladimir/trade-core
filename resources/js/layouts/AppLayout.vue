<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

import i18n from '@/i18n';
import { useAuthStore } from '@/stores/auth';

type Locale = 'ru' | 'en';
type Menu = 'sales' | 'inventory' | 'catalog' | null;

const router = useRouter();
const route = useRoute();
const auth = useAuthStore();

const currentLocale = computed(() => i18n.global.locale.value);
const openMenu = ref<Menu>(null);

const isSalesActive = computed(() =>
    ['orders', 'orders.create', 'orders.show', 'customers', 'customers.create', 'customers.edit'].includes(String(route.name)),
);

const isInventoryActive = computed(() =>
    ['warehouses', 'warehouses.create', 'warehouses.edit', 'stocks', 'stock-movements'].includes(String(route.name)),
);

const isCatalogActive = computed(() =>
    ['products', 'products.create', 'products.edit', 'categories', 'categories.create', 'categories.edit'].includes(String(route.name)),
);

function toggleMenu(menu: Exclude<Menu, null>): void {
    openMenu.value = openMenu.value === menu ? null : menu;
}

function closeMenu(): void {
    openMenu.value = null;
}

function setLocale(locale: Locale): void {
    i18n.global.locale.value = locale;
    localStorage.setItem('trade-core:locale', locale);
}

async function handleLogout(): Promise<void> {
    try {
        await auth.logout();
        await router.replace({ name: 'login' });
    } catch {
        // The user remains authenticated if logout fails.
    }
}
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-gray-50 text-gray-900">
        <header class="relative z-10 shrink-0 border-b border-gray-200 bg-white">
            <nav class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between px-6">
                <RouterLink
                    :to="{ name: 'dashboard' }"
                    class="rounded text-xl font-semibold tracking-tight transition hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600"
                >
                    TradeCore
                </RouterLink>

                <div class="flex items-center gap-1">
                    <template v-if="auth.isAuthenticated">
                        <!-- Sales -->
                        <div class="relative">
                            <button
                                type="button"
                                class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-gray-100"
                                :class="isSalesActive ? 'bg-gray-100 text-gray-900' : 'text-gray-600'"
                                :aria-expanded="openMenu === 'sales'"
                                aria-haspopup="true"
                                @click="toggleMenu('sales')"
                            >
                                {{ $t('navigation.sales') }}
                                <svg
                                    class="size-4 transition-transform"
                                    :class="{ 'rotate-180': openMenu === 'sales' }"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>

                            <div
                                v-if="openMenu === 'sales'"
                                class="absolute top-full left-0 mt-2 w-48 rounded-lg border border-gray-200 bg-white p-1 shadow-lg"
                                role="menu"
                            >
                                <RouterLink
                                    :to="{ name: 'orders' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.orders') }}
                                </RouterLink>
                                <RouterLink
                                    :to="{ name: 'customers' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.customers') }}
                                </RouterLink>
                            </div>
                        </div>

                        <!-- Inventory -->
                        <div class="relative">
                            <button
                                type="button"
                                class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-gray-100"
                                :class="isInventoryActive ? 'bg-gray-100 text-gray-900' : 'text-gray-600'"
                                :aria-expanded="openMenu === 'inventory'"
                                aria-haspopup="true"
                                @click="toggleMenu('inventory')"
                            >
                                {{ $t('navigation.warehouse') }}
                                <svg
                                    class="size-4 transition-transform"
                                    :class="{ 'rotate-180': openMenu === 'inventory' }"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>

                            <div
                                v-if="openMenu === 'inventory'"
                                class="absolute top-full left-0 mt-2 w-48 rounded-lg border border-gray-200 bg-white p-1 shadow-lg"
                                role="menu"
                            >
                                <RouterLink
                                    :to="{ name: 'warehouses' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.warehouses') }}
                                </RouterLink>
                                <RouterLink
                                    :to="{ name: 'stocks' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.inventory') }}
                                </RouterLink>
                                <RouterLink
                                    :to="{ name: 'stock-movements' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.stockMovements') }}
                                </RouterLink>
                            </div>
                        </div>

                        <!-- Catalog -->
                        <div class="relative">
                            <button
                                type="button"
                                class="flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-gray-100"
                                :class="isCatalogActive ? 'bg-gray-100 text-gray-900' : 'text-gray-600'"
                                :aria-expanded="openMenu === 'catalog'"
                                aria-haspopup="true"
                                @click="toggleMenu('catalog')"
                            >
                                {{ $t('navigation.catalog') }}
                                <svg
                                    class="size-4 transition-transform"
                                    :class="{ 'rotate-180': openMenu === 'catalog' }"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>

                            <div
                                v-if="openMenu === 'catalog'"
                                class="absolute top-full left-0 mt-2 w-48 rounded-lg border border-gray-200 bg-white p-1 shadow-lg"
                                role="menu"
                            >
                                <RouterLink
                                    :to="{ name: 'products' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.products') }}
                                </RouterLink>
                                <RouterLink
                                    :to="{ name: 'categories' }"
                                    class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                                    active-class="bg-gray-100 text-gray-900"
                                    role="menuitem"
                                    @click="closeMenu"
                                >
                                    {{ $t('navigation.categories') }}
                                </RouterLink>
                            </div>
                        </div>

                        <!-- Users-->
                        <RouterLink
                            v-if="auth.user?.role === 'admin'"
                            :to="{ name: 'users' }"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100"
                            active-class="bg-gray-100 text-gray-900"
                        >
                            {{ $t('navigation.users') }}
                        </RouterLink>
                    </template>

                    <span class="mr-2 text-sm text-gray-500">
                        {{ $t('common.language') }}
                    </span>

                    <button
                        v-for="locale in ['ru', 'en'] as const"
                        :key="locale"
                        type="button"
                        class="cursor-pointer rounded px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="currentLocale === locale ? 'bg-gray-900 text-white' : 'text-gray-600 hover:bg-gray-100'"
                        :aria-pressed="currentLocale === locale"
                        @click="setLocale(locale)"
                    >
                        {{ locale.toUpperCase() }}
                    </button>

                    <div v-if="auth.isAuthenticated" class="flex items-center gap-3">
                        <span class="text-sm text-gray-600">
                            {{ auth.user?.name }}
                        </span>

                        <button
                            type="button"
                            :disabled="auth.isLoading"
                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium transition hover:bg-gray-100 disabled:opacity-60"
                            @click="handleLogout"
                        >
                            {{ $t('auth.logout') }}
                        </button>
                    </div>
                </div>
            </nav>
        </header>

        <main class="mx-auto flex w-full max-w-7xl flex-1 flex-col px-6 py-8">
            <RouterView />
        </main>
    </div>
</template>
