import { reactive, watch } from 'vue';

export type SortDirection = 'asc' | 'desc';
export type FilterParams = Record<string, unknown>;

interface UseFilterOptions<TFilters extends FilterParams> {
    initialFilters?: TFilters;
    initialSearch?: string;
    initialPage?: number;
    initialPerPage?: number;
    initialSortBy?: string | null;
    initialSortDirection?: SortDirection;
    onChange?: (params: FilterParams) => void;
}

export function useFilter<TFilters extends FilterParams = FilterParams>(options: UseFilterOptions<TFilters> = {}) {
    const filter = reactive({
        search: options.initialSearch ?? '',
        page: options.initialPage ?? 1,
        perPage: options.initialPerPage ?? 15,
        sortBy: options.initialSortBy ?? null,
        sortDirection: options.initialSortDirection ?? ('asc' as SortDirection),
        filters: { ...options.initialFilters } as TFilters,

        get queryParams(): FilterParams {
            return {
                ...this.filters,
                ...(this.search.trim() ? { search: this.search.trim() } : {}),
                page: this.page,
                per_page: this.perPage,
                ...(this.sortBy ? { sort: this.sortBy, direction: this.sortDirection } : {}),
            };
        },

        reset(): void {
            this.search = options.initialSearch ?? '';
            this.page = options.initialPage ?? 1;
            this.perPage = options.initialPerPage ?? 15;
            this.sortBy = options.initialSortBy ?? null;
            this.sortDirection = options.initialSortDirection ?? 'asc';
            this.page = options.initialPage ?? 1;
            Object.assign(this.filters, options.initialFilters ?? {});
        },
    });

    watch(
        () => filter.search,
        () => {
            filter.page = 1;
        },
        { flush: 'sync' },
    );

    watch(
        () => filter.filters,
        () => {
            filter.page = 1;
        },
        { deep: true, flush: 'sync' },
    );

    watch(
        () => filter.queryParams,
        (params) => options.onChange?.(params),
        { deep: true, immediate: true },
    );

    return filter;
}
