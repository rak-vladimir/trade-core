import { isReactive, nextTick, reactive } from 'vue';
import { describe, expect, it, vi } from 'vitest';

import { useFilter } from '../useFilter';

type ProductFilters = {
    category_id: number | null;
    active: boolean | null;
};

const initialFilters: ProductFilters = {
    category_id: null,
    active: null,
};

describe('useFilter', () => {
    it('initializes reactive filter state', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
            initialSortBy: 'name',
        });

        expect(isReactive(filter)).toBe(true);
        expect(filter.search).toBe('');
        expect(filter.page).toBe(1);
        expect(filter.perPage).toBe(15);
        expect(filter.sortBy).toBe('name');
        expect(filter.sortDirection).toBe('asc');
        expect(filter.filters).toEqual(initialFilters);
        expect(filter.isDirty).toBe(false);
    });

    it('returns filter data without internal properties', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
            initialSortBy: 'name',
        });

        expect(filter.data()).toEqual({
            search: '',
            page: 1,
            perPage: 15,
            sortBy: 'name',
            sortDirection: 'asc',
            filters: initialFilters,
        });
    });

    it('builds query parameters', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters: {
                category_id: 5,
                active: true,
            },
            initialSearch: '  Laravel  ',
            initialSortBy: 'name',
            initialSortDirection: 'desc',
        });

        expect(filter.queryParams).toEqual({
            category_id: 5,
            active: true,
            search: 'Laravel',
            page: 1,
            per_page: 15,
            sort: 'name',
            direction: 'desc',
        });
    });

    it('omits empty search and sorting parameters', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        expect(filter.queryParams).toEqual({
            category_id: null,
            active: null,
            page: 1,
            per_page: 15,
        });
    });

    it('tracks changes and restores defaults', async () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.search = 'Laravel';

        await nextTick();

        expect(filter.isDirty).toBe(true);

        filter.reset();

        await nextTick();

        expect(filter.search).toBe('');
        expect(filter.isDirty).toBe(false);
    });

    it('updates defaults', async () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.search = 'Laravel';
        filter.defaults();

        await nextTick();

        expect(filter.isDirty).toBe(false);

        filter.search = 'Vue';
        filter.reset();

        expect(filter.search).toBe('Laravel');
    });

    it('updates a single default value', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.defaults('search', 'Laravel');
        filter.search = 'Vue';

        filter.reset('search');

        expect(filter.search).toBe('Laravel');
    });

    it('resets selected fields', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.search = 'Laravel';
        filter.perPage = 30;

        filter.reset('search');

        expect(filter.search).toBe('');
        expect(filter.perPage).toBe(30);
    });

    it('resets nested filters', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters: {
                category_id: 5,
                active: true,
            },
        });

        filter.filters.category_id = 10;
        filter.filters.active = false;

        filter.reset('filters');

        expect(filter.filters).toEqual({
            category_id: 5,
            active: true,
        });
    });

    it('resets page when search or filters change', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.page = 3;
        filter.search = 'Laravel';

        expect(filter.page).toBe(1);

        filter.page = 4;
        filter.filters.category_id = 5;

        expect(filter.page).toBe(1);
    });

    it('resets page when sorting or page size changes', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters,
        });

        filter.page = 3;
        filter.sortBy = 'price';

        expect(filter.page).toBe(1);

        filter.page = 4;
        filter.perPage = 30;

        expect(filter.page).toBe(1);
    });

    it('calls onChange immediately and when query parameters change', async () => {
        const onChange = vi.fn();

        const filter = useFilter<ProductFilters>({
            initialFilters,
            onChange,
        });

        expect(onChange).toHaveBeenCalledOnce();

        filter.search = 'Laravel';

        await nextTick();

        expect(onChange).toHaveBeenLastCalledWith(
            expect.objectContaining({
                search: 'Laravel',
                page: 1,
            }),
        );
    });

    it('does not mutate reactive initial filters', () => {
        const filters = reactive<ProductFilters>({
            category_id: 5,
            active: true,
        });

        const filter = useFilter<ProductFilters>({
            initialFilters: filters,
        });

        filter.filters.category_id = 10;

        expect(filters.category_id).toBe(5);
    });

    it('does not expose mutable internal data through data()', () => {
        const filter = useFilter<ProductFilters>({
            initialFilters: {
                category_id: 5,
                active: true,
            },
        });

        const data = filter.data();

        data.filters.category_id = 10;

        expect(filter.filters.category_id).toBe(5);
    });

    it('calls onChange only once when resetting multiple fields', () => {
        const onChange = vi.fn();

        const filter = useFilter<ProductFilters>({
            initialFilters: {
                category_id: 5,
                active: true,
            },
            initialSearch: 'Laravel',
            onChange,
        });

        onChange.mockClear();

        filter.search = 'Vue';
        filter.filters.category_id = 10;
        filter.perPage = 30;

        onChange.mockClear();

        filter.reset();

        expect(onChange).toHaveBeenCalledOnce();
        expect(filter.search).toBe('Laravel');
        expect(filter.filters.category_id).toBe(5);
        expect(filter.perPage).toBe(15);
    });

    it('does not call onChange when only isDirty changes', () => {
        const onChange = vi.fn();

        const filter = useFilter<ProductFilters>({
            initialFilters,
            onChange,
        });

        onChange.mockClear();

        filter.search = 'Laravel';

        expect(onChange).toHaveBeenCalledOnce();

        onChange.mockClear();

        filter.defaults();

        expect(filter.isDirty).toBe(false);
        expect(onChange).not.toHaveBeenCalled();
    });

    it('resets page and calls onChange only once when filter criteria change', () => {
        const onChange = vi.fn();

        const filter = useFilter<ProductFilters>({
            initialFilters,
            onChange,
        });

        filter.page = 3;
        onChange.mockClear();

        filter.search = 'Laravel';

        expect(filter.page).toBe(1);
        expect(onChange).toHaveBeenCalledOnce();
        expect(onChange).toHaveBeenCalledWith(
            expect.objectContaining({
                search: 'Laravel',
                page: 1,
            }),
        );
    });

    it('ignores sort direction changes when sorting is disabled', () => {
        const onChange = vi.fn();

        const filter = useFilter<ProductFilters>({
            initialFilters,
            onChange,
        });

        onChange.mockClear();

        filter.sortDirection = 'desc';

        expect(onChange).not.toHaveBeenCalled();
    });
});
