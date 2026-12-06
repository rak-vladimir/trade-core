<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';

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
        <header class="shrink-0 border-b border-gray-200 bg-white">
            <nav class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between px-6">
                <span class="text-xl font-semibold tracking-tight"> TradeCore </span>

                <div class="flex items-center gap-1" role="group" :aria-label="$t('common.language')">
                    <template v-if="auth.isAuthenticated">
                        <RouterLink
                            :to="{ name: 'products' }"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900"
                            active-class="bg-gray-100 text-gray-900"
                        >
                            {{ $t('navigation.products') }}
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'categories' }"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900"
                            active-class="bg-gray-100 text-gray-900"
                        >
                            {{ $t('navigation.categories') }}
                        </RouterLink>
                        <RouterLink
                            :to="{ name: 'warehouses' }"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900"
                            active-class="bg-gray-100 text-gray-900"
                        >
                            {{ $t('navigation.warehouses') }}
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
