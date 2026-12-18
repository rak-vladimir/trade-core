import type { UserRole } from '@/types/users';

export type ValidationErrors = Record<string, string[]>;
/**
 * Standard Laravel JSON validation error response.
 */
export interface ApiErrorResponse {
    message: string;
    errors?: ValidationErrors;
}

/**
 * Authenticated application user.
 */
export interface AuthenticatedUser {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    role: UserRole;
}
