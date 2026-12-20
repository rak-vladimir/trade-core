import { reactive, watch } from 'vue';
import type { AxiosProgressEvent, AxiosRequestConfig, AxiosResponse } from 'axios';

import api from '@/services/api';
import { ApiError } from '@/services/api-errors';
import { cloneDeep, isEqual } from '@/utils/object';

export type FormMethod = 'get' | 'post' | 'put' | 'patch' | 'delete';
export type FormErrors = Record<string, string | string[]>;

export interface FormProgress {
    loaded: number;
    total?: number;
    percentage?: number;
}

export interface FormSubmitOptions extends Omit<AxiosRequestConfig, 'method' | 'url' | 'data' | 'signal' | 'onUploadProgress'> {
    onSuccess?: (response: AxiosResponse<unknown>) => void | Promise<void>;
    onError?: (error: unknown) => void | Promise<void>;
    onFinish?: () => void | Promise<void>;
}

export type FormTransform<T extends object> = (data: T) => unknown;

export interface FormState<T extends object> {
    isDirty: boolean;
    errors: FormErrors;
    hasErrors: boolean;
    processing: boolean;
    progress: FormProgress | null;
    wasSuccessful: boolean;
    recentlySuccessful: boolean;

    data(): T;
    transform(callback: FormTransform<T>): this;
    defaults(): this;
    defaults<K extends keyof T>(field: K, value: T[K]): this;
    defaults(fields: Partial<T>): this;
    reset<K extends keyof T>(...fields: K[]): this;
    clearErrors(...fields: string[]): this;
    resetAndClearErrors<K extends keyof T>(...fields: K[]): this;
    setError(field: string, value: string | string[]): this;
    setError(errors: Record<string, string | string[]>): this;
    filled(): boolean;
    filled<K extends keyof T>(...fields: K[]): boolean;

    submit(method: FormMethod, url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    get(url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    post(url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    put(url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    patch(url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    delete(url: string, options?: FormSubmitOptions): Promise<AxiosResponse<unknown>>;
    cancel(): void;
}

export type Form<T extends object> = T & FormState<T>;

function normalizeErrors(errors: Record<string, string | string[]>): FormErrors {
    return Object.fromEntries(
        Object.entries(errors).map(([field, messages]) => [field, Array.isArray(messages) ? [...messages] : messages]),
    );
}

export function useForm<T extends object>(initialData: T): Form<T> {
    const defaults = cloneDeep(initialData);

    let transformData: FormTransform<T> = (data) => data;
    let abortController: AbortController | null = null;
    let recentlySuccessfulTimeout: ReturnType<typeof setTimeout> | undefined;
    let activeRequestId = 0;

    const form = reactive({
        ...cloneDeep(defaults),

        isDirty: false,
        errors: {} as FormErrors,
        hasErrors: false,
        processing: false,
        progress: null as FormProgress | null,
        wasSuccessful: false,
        recentlySuccessful: false,

        data(): T {
            return cloneDeep(
                Object.fromEntries(Object.keys(defaults).map((key) => [key, (this as unknown as Record<string, unknown>)[key]])) as T,
            );
        },

        transform(callback: FormTransform<T>) {
            transformData = callback;

            return this;
        },

        defaults(fieldOrFields?: keyof T | Partial<T>, value?: unknown) {
            if (typeof fieldOrFields === 'undefined') {
                Object.assign(defaults, this.data());
            } else if (typeof fieldOrFields === 'string') {
                Object.assign(defaults, {
                    [fieldOrFields]: value,
                });
            } else {
                Object.assign(defaults, fieldOrFields);
            }

            this.isDirty = !isEqual(this.data(), defaults);

            return this;
        },

        reset(...fields: (keyof T)[]) {
            if (fields.length === 0) {
                Object.assign(this, cloneDeep(defaults));
            } else {
                for (const field of fields) {
                    const key = String(field);

                    if (Object.hasOwn(defaults, key)) {
                        (this as unknown as Record<string, unknown>)[key] = cloneDeep(
                            (defaults as unknown as Record<string, unknown>)[key],
                        );
                    }
                }
            }

            return this;
        },

        clearErrors(...fields: string[]) {
            if (fields.length === 0) {
                this.errors = {};
            } else {
                for (const field of fields) {
                    for (const key of Object.keys(this.errors)) {
                        if (key === field || key.startsWith(`${field}.`)) {
                            delete this.errors[key];
                        }
                    }
                }
            }

            this.hasErrors = Object.keys(this.errors).length > 0;

            return this;
        },

        resetAndClearErrors(...fields: (keyof T)[]) {
            this.reset(...fields);
            this.clearErrors(...fields.map(String));

            return this;
        },

        setError(fieldOrErrors: string | Record<string, string | string[]>, value?: string | string[]) {
            const errors = typeof fieldOrErrors === 'string' ? { [fieldOrErrors]: value ?? '' } : fieldOrErrors;

            Object.assign(this.errors, normalizeErrors(errors));
            this.hasErrors = Object.keys(this.errors).length > 0;

            return this;
        },

        filled(...fields: (keyof T)[]): boolean {
            const data = this.data();
            const keys = fields.length > 0 ? fields : (Object.keys(defaults) as (keyof T)[]);

            return keys.every((key) => {
                const value = data[key];

                if (value === null || value === undefined) {
                    return false;
                }

                if (typeof value === 'string') {
                    return value.trim().length > 0;
                }

                if (Array.isArray(value)) {
                    return value.length > 0;
                }

                return true;
            });
        },

        async submit(method: FormMethod, url: string, options: FormSubmitOptions = {}) {
            const requestId = ++activeRequestId;

            // Отменяем предыдущий запрос, если он ещё выполняется.
            abortController?.abort();

            const controller = new AbortController();
            abortController = controller;

            this.wasSuccessful = false;
            this.recentlySuccessful = false;
            clearTimeout(recentlySuccessfulTimeout);
            this.clearErrors();

            this.processing = true;
            this.progress = null;

            const { onSuccess, onError, onFinish, ...requestOptions } = options;

            try {
                const payload = transformData(this.data());

                const response = await api.request<unknown>({
                    ...requestOptions,
                    method,
                    url,
                    signal: controller.signal,
                    ...(method === 'get' ? { params: payload } : { data: payload }),
                    onUploadProgress: (event: AxiosProgressEvent) => {
                        if (activeRequestId !== requestId) {
                            return;
                        }

                        this.progress = {
                            loaded: event.loaded,
                            total: event.total,
                            percentage: event.progress === undefined ? undefined : Math.round(event.progress * 100),
                        };
                    },
                });

                if (activeRequestId === requestId) {
                    this.clearErrors();
                    this.wasSuccessful = true;
                    this.recentlySuccessful = true;

                    recentlySuccessfulTimeout = setTimeout(() => {
                        if (activeRequestId === requestId) {
                            this.recentlySuccessful = false;
                        }
                    }, 2000);

                    this.defaults();
                }

                await onSuccess?.(response);

                return response;
            } catch (error: unknown) {
                if (activeRequestId === requestId) {
                    if (error instanceof ApiError) {
                        this.setError(error.errors);
                    }
                }

                await onError?.(error);

                throw error;
            } finally {
                if (activeRequestId === requestId) {
                    this.processing = false;
                    this.progress = null;
                    abortController = null;
                }

                await onFinish?.();
            }
        },

        get(url: string, options?: FormSubmitOptions) {
            return this.submit('get', url, options);
        },

        post(url: string, options?: FormSubmitOptions) {
            return this.submit('post', url, options);
        },

        put(url: string, options?: FormSubmitOptions) {
            return this.submit('put', url, options);
        },

        patch(url: string, options?: FormSubmitOptions) {
            return this.submit('patch', url, options);
        },

        delete(url: string, options?: FormSubmitOptions) {
            return this.submit('delete', url, options);
        },

        cancel() {
            abortController?.abort();
        },
    });

    const typedForm = form as unknown as Form<T>;

    watch(
        typedForm,
        () => {
            typedForm.isDirty = !isEqual(typedForm.data(), defaults);
        },
        { deep: true },
    );

    return typedForm;
}
