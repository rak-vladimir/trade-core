import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { getCurrentUser, login, logout } from '@/services/auth';
import { ApiError } from '@/services/api-errors';
import { useAuthStore } from '../auth';

import type { AuthenticatedUser } from '@/types/api';

vi.mock('@/services/auth', () => ({
    getCurrentUser: vi.fn(),
    login: vi.fn(),
    logout: vi.fn(),
}));

const user: AuthenticatedUser = {
    id: 1,
    name: 'John Doe',
    email: 'john@example.com',
    email_verified_at: null,
    role: 'admin',
};

describe('auth store', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
    });

    it('initializes with an unauthenticated state', () => {
        const auth = useAuthStore();

        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.isInitialized).toBe(false);
        expect(auth.isLoading).toBe(false);
    });

    it('fetches the current user successfully', async () => {
        vi.mocked(getCurrentUser).mockResolvedValue(user);

        const auth = useAuthStore();

        await auth.fetchUser();

        expect(auth.user).toEqual(user);
        expect(auth.isAuthenticated).toBe(true);
        expect(auth.isInitialized).toBe(true);
        expect(auth.isLoading).toBe(false);
    });

    it('handles an unauthenticated response when fetching the user', async () => {
        vi.mocked(getCurrentUser).mockRejectedValue(new ApiError('Unauthenticated', 401));

        const auth = useAuthStore();

        await auth.fetchUser();

        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.isInitialized).toBe(true);
        expect(auth.isLoading).toBe(false);
    });

    it('propagates unexpected errors when fetching the user', async () => {
        const error = new ApiError('Server error', 500);

        vi.mocked(getCurrentUser).mockRejectedValue(error);

        const auth = useAuthStore();

        await expect(auth.fetchUser()).rejects.toBe(error);

        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.isInitialized).toBe(true);
        expect(auth.isLoading).toBe(false);
    });

    it('authenticates the user successfully', async () => {
        vi.mocked(login).mockResolvedValue(user);

        const auth = useAuthStore();

        await auth.login({
            email: user.email,
            password: 'password',
        });

        expect(login).toHaveBeenCalledWith({
            email: user.email,
            password: 'password',
        });
        expect(auth.user).toEqual(user);
        expect(auth.isAuthenticated).toBe(true);
        expect(auth.isInitialized).toBe(true);
        expect(auth.isLoading).toBe(false);
    });

    it('does not authenticate the user when login fails', async () => {
        const error = new ApiError('Invalid credentials', 422);

        vi.mocked(login).mockRejectedValue(error);

        const auth = useAuthStore();

        await expect(
            auth.login({
                email: user.email,
                password: 'wrong-password',
            }),
        ).rejects.toBe(error);

        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.isInitialized).toBe(false);
        expect(auth.isLoading).toBe(false);
    });

    it('logs out the user successfully', async () => {
        vi.mocked(login).mockResolvedValue(user);
        vi.mocked(logout).mockResolvedValue(undefined);

        const auth = useAuthStore();

        await auth.login({
            email: user.email,
            password: 'password',
        });

        await auth.logout();

        expect(logout).toHaveBeenCalledOnce();
        expect(auth.user).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(auth.isLoading).toBe(false);
    });

    it('preserves the authenticated state when logout fails', async () => {
        vi.mocked(login).mockResolvedValue(user);

        const error = new ApiError('Server error', 500);

        vi.mocked(logout).mockRejectedValue(error);

        const auth = useAuthStore();

        await auth.login({
            email: user.email,
            password: 'password',
        });

        await expect(auth.logout()).rejects.toBe(error);

        expect(auth.user).toEqual(user);
        expect(auth.isAuthenticated).toBe(true);
        expect(auth.isLoading).toBe(false);
    });
});
