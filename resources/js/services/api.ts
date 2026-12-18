import axios from 'axios';

import i18n from '@/i18n';
import { normalizeApiError } from './api-errors';

type UnauthorizedHandler = () => void | Promise<void>;

let unauthorizedHandler: UnauthorizedHandler | null = null;
let isHandlingUnauthorized = false;

export function setUnauthorizedHandler(handler: UnauthorizedHandler): void {
    unauthorizedHandler = handler;
}

const api = axios.create({
    baseURL: '/api/v1',
    timeout: 15_000,
    headers: {
        Accept: 'application/json',
    },
    withCredentials: true,
    withXSRFToken: true,
});

api.interceptors.request.use((config) => {
    config.headers.set('Accept-Language', i18n.global.locale.value);

    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error: unknown) => {
        const apiError = normalizeApiError(error);

        const requestUrl = axios.isAxiosError(error) ? error.config?.url?.split('?')[0].replace(/\/+$/, '') : undefined;

        const isAuthEndpoint = requestUrl?.endsWith('/login') || requestUrl?.endsWith('/user');

        if (apiError.status === 401 && !isAuthEndpoint && unauthorizedHandler && !isHandlingUnauthorized) {
            isHandlingUnauthorized = true;

            const handler = unauthorizedHandler;

            void Promise.resolve()
                .then(() => handler())
                .catch(() => undefined)
                .finally(() => {
                    isHandlingUnauthorized = false;
                });
        }

        return Promise.reject(apiError);
    },
);

export default api;
