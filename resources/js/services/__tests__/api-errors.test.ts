import axios, { type AxiosError } from 'axios';
import { describe, expect, it } from 'vitest';

import { ApiError, normalizeApiError } from '@/services/api-errors';
import type { ApiErrorResponse } from '@/types/api';

function createAxiosError(overrides: Partial<AxiosError<ApiErrorResponse>> = {}): AxiosError<ApiErrorResponse> {
    const config = {
        headers: new axios.AxiosHeaders(),
    };

    const response = {
        status: 422,
        statusText: 'Unprocessable Entity',
        data: {
            message: 'The given data was invalid.',
            errors: {
                email: ['The email field is required.'],
            },
        },
        headers: new axios.AxiosHeaders(),
        config,
    };

    return new axios.AxiosError<ApiErrorResponse>('Request failed', 'ERR_BAD_REQUEST', config, undefined, {
        ...response,
        ...overrides.response,
    });
}

describe('normalizeApiError', () => {
    it('normalizes an Axios validation error', () => {
        const result = normalizeApiError(createAxiosError());

        expect(result).toBeInstanceOf(ApiError);
        expect(result.name).toBe('ApiError');
        expect(result.message).toBe('The given data was invalid.');
        expect(result.status).toBe(422);
        expect(result.code).toBe('ERR_BAD_REQUEST');
        expect(result.errors).toEqual({
            email: ['The email field is required.'],
        });
        expect(result.hasValidationErrors).toBe(true);
    });

    it('uses the Axios message when the response has no message', () => {
        const error = new axios.AxiosError<ApiErrorResponse>('Network Error', 'ERR_NETWORK');

        const result = normalizeApiError(error);

        expect(result.message).toBe('Network Error');
        expect(result.status).toBeUndefined();
        expect(result.code).toBe('ERR_NETWORK');
        expect(result.hasValidationErrors).toBe(false);
    });

    it('normalizes a regular Error', () => {
        const result = normalizeApiError(new Error('Something went wrong'));

        expect(result).toBeInstanceOf(ApiError);
        expect(result.message).toBe('Something went wrong');
        expect(result.status).toBeUndefined();
        expect(result.errors).toEqual({});
    });

    it('uses a fallback message for unknown values', () => {
        const result = normalizeApiError('unexpected');

        expect(result).toBeInstanceOf(ApiError);
        expect(result.message).toBe('An unexpected error occurred.');
    });

    it('reports whether validation errors exist', () => {
        expect(new ApiError('Error').hasValidationErrors).toBe(false);

        expect(
            new ApiError('Error', 422, {
                name: ['The name field is required.'],
            }).hasValidationErrors,
        ).toBe(true);
    });
});
