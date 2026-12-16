import { reactive, toRaw, watch } from 'vue';

export type SortDirection = 'asc' | 'desc';
export type FilterParams = Record<string, unknown>;

export interface FilterData<TFilters extends FilterParams> {
    search: string;
    page: number;
    perPage: number;
    sortBy: string | null;
    sortDirection: SortDirection;
    filters: TFilters;
}

interface UseFilterOptions<TFilters extends FilterParams> {
    initialFilters?: TFilters;
    initialSearch?: string;
    initialPage?: number;
    initialPerPage?: number;
    initialSortBy?: string | null;
    initialSortDirection?: SortDirection;
    onChange?: (params: FilterParams) => void;
}

export interface FilterState<TFilters extends FilterParams> {
    isDirty: boolean;
    queryParams: FilterParams;

    data(): FilterData<TFilters>;
    defaults(): this;
    defaults<K extends keyof FilterData<TFilters>>(field: K, value: FilterData<TFilters>[K]): this;
    defaults(data: Partial<FilterData<TFilters>>): this;
    reset(): this;
    reset<K extends keyof FilterData<TFilters>>(field: K): this;
}

export type Filter<TFilters extends FilterParams> = FilterData<TFilters> & FilterState<TFilters>;

function clone<T>(value: T): T {
    function unwrap(current: unknown, seen: WeakMap<object, unknown>): unknown {
        const raw = toRaw(current);

        if (raw === null || typeof raw !== 'object') {
            return raw;
        }

        if (raw instanceof Date) {
            return new Date(raw.getTime());
        }

        const cached = seen.get(raw);

        if (cached !== undefined) {
            return cached;
        }

        const result: unknown[] | Record<string, unknown> = Array.isArray(raw) ? [] : {};

        seen.set(raw, result);

        for (const key of Object.keys(raw)) {
            (result as Record<string, unknown>)[key] = unwrap((raw as Record<string, unknown>)[key], seen);
        }

        return result;
    }

    return structuredClone(unwrap(value, new WeakMap())) as T;
}

function isEqual(left: unknown, right: unknown): boolean {
    if (Object.is(left, right)) {
        return true;
    }

    if (left instanceof Date && right instanceof Date) {
        return left.getTime() === right.getTime();
    }

    if (Array.isArray(left) && Array.isArray(right)) {
        return left.length === right.length && left.every((value, index) => isEqual(value, right[index]));
    }

    if (
        left !== null &&
        right !== null &&
        typeof left === 'object' &&
        typeof right === 'object' &&
        !Array.isArray(left) &&
        !Array.isArray(right)
    ) {
        const leftRecord = left as Record<string, unknown>;
        const rightRecord = right as Record<string, unknown>;
        const leftKeys = Object.keys(leftRecord);
        const rightKeys = Object.keys(rightRecord);

        return (
            leftKeys.length === rightKeys.length &&
            leftKeys.every((key) => Object.hasOwn(rightRecord, key) && isEqual(leftRecord[key], rightRecord[key]))
        );
    }

    return false;
}

export function useFilter<TFilters extends FilterParams = FilterParams>(options: UseFilterOptions<TFilters> = {}): Filter<TFilters> {
    const initialData: FilterData<TFilters> = {
        search: options.initialSearch ?? '',
        page: options.initialPage ?? 1,
        perPage: options.initialPerPage ?? 15,
        sortBy: options.initialSortBy ?? null,
        sortDirection: options.initialSortDirection ?? 'asc',
        filters: clone((options.initialFilters ?? {}) as TFilters),
    };

    const defaults = clone(initialData);

    const filter = reactive({
        ...clone(initialData),

        isDirty: false,

        get queryParams(): FilterParams {
            return {
                ...this.filters,
                ...(this.search.trim() ? { search: this.search.trim() } : {}),
                page: this.page,
                per_page: this.perPage,
                ...(this.sortBy ? { sort: this.sortBy, direction: this.sortDirection } : {}),
            };
        },

        data(): FilterData<TFilters> {
            return clone({
                search: this.search,
                page: this.page,
                perPage: this.perPage,
                sortBy: this.sortBy,
                sortDirection: this.sortDirection,
                filters: this.filters,
            });
        },

        defaults(fieldOrData?: keyof FilterData<TFilters> | Partial<FilterData<TFilters>>, value?: unknown) {
            if (typeof fieldOrData === 'undefined') {
                Object.assign(defaults, this.data());
            } else if (typeof fieldOrData === 'string') {
                Object.assign(defaults, {
                    [fieldOrData]: clone(value),
                });
            } else {
                Object.assign(defaults, clone(fieldOrData));
            }

            this.isDirty = !isEqual(this.data(), defaults);

            return this;
        },

        reset(...fields: (keyof FilterData<TFilters>)[]) {
            applyChanges(() => {
                if (fields.length === 0) {
                    Object.assign(this, clone(defaults));
                } else {
                    for (const field of fields) {
                        if (field === 'filters') {
                            Object.keys(this.filters).forEach((filterKey) => {
                                delete this.filters[filterKey];
                            });

                            Object.assign(this.filters, clone(defaults.filters));
                        } else {
                            (this as unknown as Record<string, unknown>)[field] = clone(defaults[field]);
                        }
                    }
                }
            });

            return this;
        },
    });

    const typedFilter = filter as unknown as Filter<TFilters>;

    let isUpdating = false;
    let previousData = clone(initialData);
    let previousQueryParams: FilterParams | null = null;

    function getFilterCriteria(data: FilterData<TFilters>) {
        return {
            search: data.search,
            perPage: data.perPage,
            sortBy: data.sortBy,
            ...(data.sortBy ? { sortDirection: data.sortDirection } : {}),
            filters: data.filters,
        };
    }

    function handleChange(): void {
        if (isUpdating) {
            return;
        }

        isUpdating = true;

        let currentData = typedFilter.data();

        const criteriaChanged = !isEqual(getFilterCriteria(currentData), getFilterCriteria(previousData));

        if (criteriaChanged && currentData.page !== 1) {
            typedFilter.page = 1;
            currentData = typedFilter.data();
        }

        typedFilter.isDirty = !isEqual(currentData, defaults);

        const currentQueryParams = clone(typedFilter.queryParams);
        const queryChanged = previousQueryParams === null || !isEqual(currentQueryParams, previousQueryParams);

        previousData = currentData;
        previousQueryParams = currentQueryParams;

        isUpdating = false;

        if (queryChanged) {
            options.onChange?.(currentQueryParams);
        }
    }

    function applyChanges(callback: () => void): void {
        isUpdating = true;

        callback();

        isUpdating = false;

        handleChange();
    }

    watch(typedFilter, handleChange, {
        deep: true,
        immediate: true,
        flush: 'sync',
    });

    return typedFilter;
}
