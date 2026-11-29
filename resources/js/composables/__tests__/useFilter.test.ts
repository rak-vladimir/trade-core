import { nextTick } from 'vue';
import { describe, expect, it, vi } from 'vitest';

import { useFilter } from '../useFilter';

describe('useFilter', () => {
    it('initializes with default values', () => {
        const filter = useFilter();

        expect(filter.search).toBe('');
        expect(filter.page).toBe(1);
        expect(filter.perPage).toBe(15);
        expect(filter.sortBy).toBeNull();
        expect(filter.sortDirection).toBe('asc');
        expect(filter.queryParams).toEqual({
            page: 1,
            per_page: 15,
        });
    });

    it('initializes with custom values', () => {
        const filter = useFilter({
            initialSearch: 'Laptop',
            initialPage: 2,
            initialPerPage: 25,
            initialSortBy: 'price',
            initialSortDirection: 'desc',
            initialFilters: {
                category_id: 3,
                is_active: true,
            },
        });

        expect(filter.queryParams).toEqual({
            category_id: 3,
            is_active: true,
            search: 'Laptop',
            page: 2,
            per_page: 25,
            sort: 'price',
            direction: 'desc',
        });
    });

    it('trims search when building query params', () => {
        const filter = useFilter();

        filter.search = '  Laptop  ';

        expect(filter.queryParams.search).toBe('Laptop');
    });

    it('omits empty search from query params', () => {
        const filter = useFilter();

        filter.search = '   ';

        expect(filter.queryParams).not.toHaveProperty('search');
    });

    it('includes sorting params only when sortBy is set', () => {
        const filter = useFilter();

        expect(filter.queryParams).not.toHaveProperty('sort');
        expect(filter.queryParams).not.toHaveProperty('direction');

        filter.sortBy = 'name';
        filter.sortDirection = 'desc';

        expect(filter.queryParams).toMatchObject({
            sort: 'name',
            direction: 'desc',
        });
    });

    it('resets filters to their initial values', () => {
        const filter = useFilter({
            initialSearch: 'Laptop',
            initialPage: 2,
            initialPerPage: 25,
            initialSortBy: 'price',
            initialSortDirection: 'desc',
            initialFilters: {
                category_id: 3,
            },
        });

        filter.search = 'Phone';
        filter.page = 5;
        filter.perPage = 50;
        filter.sortBy = 'name';
        filter.sortDirection = 'asc';
        filter.filters.category_id = 7;

        filter.reset();

        expect(filter.queryParams).toEqual({
            category_id: 3,
            search: 'Laptop',
            page: 2,
            per_page: 25,
            sort: 'price',
            direction: 'desc',
        });
    });

    it('calls onChange when query params change', async () => {
        const onChange = vi.fn();
        const filter = useFilter({ onChange });

        filter.search = 'Laptop';

        await nextTick();

        expect(onChange).toHaveBeenCalledWith({
            search: 'Laptop',
            page: 1,
            per_page: 15,
        });
    });

    it('resets page when search changes', () => {
        const filter = useFilter();

        filter.page = 3;
        filter.search = 'Laptop';

        expect(filter.page).toBe(1);
    });

    it('resets page when filters change', () => {
        const filter = useFilter({
            initialFilters: {
                category_id: 1,
            },
        });

        filter.page = 3;
        filter.filters.category_id = 2;

        expect(filter.page).toBe(1);
    });
});
