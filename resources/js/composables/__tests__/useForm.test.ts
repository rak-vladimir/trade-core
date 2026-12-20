import { isReactive, nextTick, reactive } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { AxiosResponse } from 'axios';

import api from '@/services/api';
import { ApiError } from '@/services/api-errors';
import { useForm } from '../useForm';

vi.mock('@/services/api', () => ({
    default: {
        request: vi.fn(),
    },
}));

describe('useForm', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('initializes reactive form fields and state', () => {
        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        expect(isReactive(form)).toBe(true);
        expect(form.name).toBe('John');
        expect(form.email).toBe('john@example.com');
        expect(form.errors).toEqual({});
        expect(form.processing).toBe(false);
        expect(form.hasErrors).toBe(false);
        expect(form.isDirty).toBe(false);
    });

    it('returns only form data without internal properties', () => {
        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        expect(form.data()).toEqual({
            name: 'John',
            email: 'john@example.com',
        });
    });

    it('checks all form fields when no fields are specified', () => {
        const form = useForm({
            name: 'John',
            email: '',
        });

        expect(form.filled()).toBe(false);

        form.email = 'john@example.com';

        expect(form.filled()).toBe(true);
    });

    it('checks only the specified form fields', () => {
        const form = useForm({
            name: 'John',
            email: '',
        });

        expect(form.filled('name')).toBe(true);
        expect(form.filled('email')).toBe(false);
        expect(form.filled('name', 'email')).toBe(false);
    });

    it('treats null, undefined, blank strings and empty arrays as unfilled', () => {
        const form = useForm({
            nullable: null as string | null,
            optional: undefined as string | undefined,
            blank: '   ',
            tags: [] as string[],
        });

        expect(form.filled('nullable')).toBe(false);
        expect(form.filled('optional')).toBe(false);
        expect(form.filled('blank')).toBe(false);
        expect(form.filled('tags')).toBe(false);
    });

    it('treats false and zero as filled values', () => {
        const form = useForm({
            enabled: false,
            count: 0,
        });

        expect(form.filled()).toBe(true);
        expect(form.filled('enabled')).toBe(true);
        expect(form.filled('count')).toBe(true);
    });

    it('submits all fields by default', async () => {
        const response = { data: { id: 1 } } as AxiosResponse<unknown>;

        vi.mocked(api.request).mockResolvedValue(response);

        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        await form.post('/users');

        expect(api.request).toHaveBeenCalledWith(
            expect.objectContaining({
                method: 'post',
                url: '/users',
                data: {
                    name: 'John',
                    email: 'john@example.com',
                },
            }),
        );

        expect(form.wasSuccessful).toBe(true);
        expect(form.recentlySuccessful).toBe(true);
        expect(form.processing).toBe(false);
    });

    it('transforms data before submission', async () => {
        vi.mocked(api.request).mockResolvedValue({} as AxiosResponse<unknown>);

        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        form.transform((data) => ({
            ...data,
            name: data.name.toUpperCase(),
        }));

        await form.post('/users');

        expect(api.request).toHaveBeenCalledWith(
            expect.objectContaining({
                data: {
                    name: 'JOHN',
                    email: 'john@example.com',
                },
            }),
        );
    });

    it('submits GET form data as query parameters', async () => {
        vi.mocked(api.request).mockResolvedValue({} as AxiosResponse<unknown>);

        const form = useForm({
            search: 'Laravel',
        });

        await form.get('/users');

        expect(api.request).toHaveBeenCalledWith(
            expect.objectContaining({
                method: 'get',
                url: '/users',
                params: {
                    search: 'Laravel',
                },
            }),
        );
    });

    it('tracks changes and restores defaults', async () => {
        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        form.name = 'Jane';

        await nextTick();

        expect(form.isDirty).toBe(true);

        form.reset('name');

        await nextTick();

        expect(form.name).toBe('John');
        expect(form.isDirty).toBe(false);
    });

    it('updates defaults', async () => {
        const form = useForm({
            name: 'John',
        });

        form.name = 'Jane';
        form.defaults();

        await nextTick();

        expect(form.isDirty).toBe(false);

        form.name = 'Jack';
        form.reset();

        expect(form.name).toBe('Jane');
    });

    it('resets nested objects and arrays', () => {
        const form = useForm({
            profile: {
                city: 'London',
            },
            tags: ['php', 'laravel'],
        });

        form.profile.city = 'Paris';
        form.tags.push('vue');

        form.reset();

        expect(form.profile.city).toBe('London');
        expect(form.tags).toEqual(['php', 'laravel']);
    });

    it('clears errors when requested', () => {
        const form = useForm({
            name: '',
            email: '',
        });

        form.setError({
            name: 'Required',
            email: ['Invalid email', 'Another error'],
        });

        expect(form.errors).toEqual({
            name: 'Required',
            email: ['Invalid email', 'Another error'],
        });
        expect(form.hasErrors).toBe(true);

        form.clearErrors('email');

        expect(form.errors).toEqual({
            name: 'Required',
        });
        expect(form.hasErrors).toBe(true);

        form.clearErrors();

        expect(form.errors).toEqual({});
        expect(form.hasErrors).toBe(false);
    });

    it('clears nested field errors', () => {
        const form = useForm({
            items: [{ quantity: 1 }],
        });

        form.setError({
            'items.0.quantity': 'Must be greater than zero',
            name: 'Required',
        });

        form.clearErrors('items');

        expect(form.errors).toEqual({
            name: 'Required',
        });
    });

    it('resets selected fields and their errors', () => {
        const form = useForm({
            name: 'John',
            email: 'john@example.com',
        });

        form.name = 'Jane';
        form.email = 'jane@example.com';

        form.setError({
            name: 'Invalid name',
            email: 'Invalid email',
        });

        form.resetAndClearErrors('name');

        expect(form.name).toBe('John');
        expect(form.email).toBe('jane@example.com');
        expect(form.errors).toEqual({
            email: 'Invalid email',
        });
    });

    it('populates validation errors when API request fails', async () => {
        const error = new ApiError('Validation failed', 422, {
            email: ['The email field is required.'],
        });

        vi.mocked(api.request).mockRejectedValue(error);

        const form = useForm({
            email: '',
        });

        await expect(form.post('/users')).rejects.toBe(error);

        expect(form.errors.email).toEqual(['The email field is required.']);
        expect(form.hasErrors).toBe(true);
        expect(form.processing).toBe(false);
        expect(form.wasSuccessful).toBe(false);
    });

    it('does not mutate reactive initial data', () => {
        const initialData = reactive({
            name: 'John',
            profile: {
                city: 'London',
            },
            tags: ['php', 'laravel'],
        });

        const form = useForm(initialData);

        form.profile.city = 'Paris';
        form.tags.push('vue');

        expect(initialData.profile.city).toBe('London');
        expect(initialData.tags).toEqual(['php', 'laravel']);
    });

    it('submits nested data without reactive proxies', async () => {
        vi.mocked(api.request).mockResolvedValue({} as AxiosResponse<unknown>);

        const form = useForm({
            profile: {
                city: 'London',
            },
            tags: ['php', 'laravel'],
        });

        await form.post('/users');

        const payload = vi.mocked(api.request).mock.calls[0][0].data as {
            profile: object;
            tags: object;
        };

        expect(payload).toEqual({
            profile: {
                city: 'London',
            },
            tags: ['php', 'laravel'],
        });

        expect(isReactive(payload.profile)).toBe(false);
        expect(isReactive(payload.tags)).toBe(false);
    });

    it('calls submit lifecycle callbacks', async () => {
        vi.mocked(api.request).mockResolvedValue({} as AxiosResponse<unknown>);

        const onSuccess = vi.fn();
        const onFinish = vi.fn();

        const form = useForm({
            name: 'John',
        });

        await form.post('/users', {
            onSuccess,
            onFinish,
        });

        expect(onSuccess).toHaveBeenCalledOnce();
        expect(onFinish).toHaveBeenCalledOnce();
    });
});
