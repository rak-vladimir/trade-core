import { computed, ref } from 'vue';
import { defineStore } from 'pinia';

import { getCategories, getCurrencies, getUnits } from '@/services/catalog';

import type { Category, Currency, Unit } from '@/types/catalog';

export const useCatalogStore = defineStore('catalog', () => {
    const units = ref<Unit[]>([]);
    const currencies = ref<Currency[]>([]);
    const categories = ref<Category[]>([]);

    const isLoaded = ref(false);
    const isLoading = ref(false);

    let loadPromise: Promise<void> | null = null;

    const unitsById = computed(() => new Map(units.value.map((unit) => [unit.id, unit])));

    const currenciesById = computed(() => new Map(currencies.value.map((currency) => [currency.id, currency])));

    const categoriesById = computed(() => {
        const result = new Map<number, Category>();

        function addCategories(items: Category[]): void {
            for (const category of items) {
                result.set(category.id, category);

                if (category.children?.length) {
                    addCategories(category.children);
                }
            }
        }

        addCategories(categories.value);

        return result;
    });

    async function load(): Promise<void> {
        if (isLoaded.value) {
            return;
        }

        if (loadPromise) {
            return loadPromise;
        }

        isLoading.value = true;

        loadPromise = Promise.all([getUnits(), getCurrencies(), getCategories()])
            .then(([loadedUnits, loadedCurrencies, loadedCategories]) => {
                units.value = loadedUnits;
                currencies.value = loadedCurrencies;
                categories.value = loadedCategories;

                isLoaded.value = true;
            })
            .finally(() => {
                isLoading.value = false;
                loadPromise = null;
            });

        return loadPromise;
    }

    return {
        units,
        currencies,
        categories,
        unitsById,
        currenciesById,
        categoriesById,
        isLoaded,
        isLoading,
        load,
    };
});
