<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';

import Navbar from '@/components/ui/Navbar.vue';
import NavbarDropdown from '@/components/ui/NavbarDropdown.vue';
import NavbarItem from '@/components/ui/NavbarItem.vue';
import i18n from '@/i18n';
import { useAuthStore } from '@/stores/auth';

type Locale = 'ru' | 'en';

const router = useRouter();
const auth = useAuthStore();

const currentLocale = computed(() => i18n.global.locale.value);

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
            <Navbar>
                <template #brand>
                    <RouterLink
                        :to="{ name: 'dashboard' }"
                        class="rounded text-xl font-semibold tracking-tight transition hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600"
                    >
                        TradeCore
                    </RouterLink>
                </template>

                <template v-if="auth.isAuthenticated">
                    <NavbarDropdown name="sales">
                        <template #trigger>
                            {{ $t('navigation.sales') }}
                        </template>

                        <NavbarItem :to="{ name: 'orders' }" variant="dropdown">
                            {{ $t('navigation.orders') }}
                        </NavbarItem>

                        <NavbarItem :to="{ name: 'customers' }" variant="dropdown">
                            {{ $t('navigation.customers') }}
                        </NavbarItem>
                    </NavbarDropdown>

                    <NavbarDropdown name="inventory">
                        <template #trigger>
                            {{ $t('navigation.warehouse') }}
                        </template>

                        <NavbarItem :to="{ name: 'warehouses' }" variant="dropdown">
                            {{ $t('navigation.warehouses') }}
                        </NavbarItem>

                        <NavbarItem :to="{ name: 'stocks' }" variant="dropdown">
                            {{ $t('navigation.inventory') }}
                        </NavbarItem>

                        <NavbarItem :to="{ name: 'stock-movements' }" variant="dropdown">
                            {{ $t('navigation.stockMovements') }}
                        </NavbarItem>
                    </NavbarDropdown>

                    <NavbarDropdown name="catalog">
                        <template #trigger>
                            {{ $t('navigation.catalog') }}
                        </template>

                        <NavbarItem :to="{ name: 'products' }" variant="dropdown">
                            {{ $t('navigation.products') }}
                        </NavbarItem>

                        <NavbarItem :to="{ name: 'categories' }" variant="dropdown">
                            {{ $t('navigation.categories') }}
                        </NavbarItem>
                    </NavbarDropdown>

                    <NavbarItem v-if="auth.user?.role === 'admin'" :to="{ name: 'users' }">
                        {{ $t('navigation.users') }}
                    </NavbarItem>
                </template>

                <template #actions>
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

                    <template v-if="auth.isAuthenticated">
                        <RouterLink
                            :to="{ name: 'profile' }"
                            class="rounded text-sm font-medium text-gray-600 transition hover:text-blue-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600"
                        >
                            {{ auth.user?.name }}
                        </RouterLink>

                        <button
                            type="button"
                            :disabled="auth.isLoading"
                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium transition hover:bg-gray-100 disabled:opacity-60"
                            @click="handleLogout"
                        >
                            {{ $t('auth.logout') }}
                        </button>
                    </template>
                </template>
            </Navbar>
        </header>

        <main class="mx-auto flex w-full max-w-7xl flex-1 flex-col px-6 py-8">
            <RouterView />
        </main>
    </div>
</template>
