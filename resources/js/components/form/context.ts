import type { ComputedRef, InjectionKey } from 'vue';

export interface FormContext {
    errors: Record<string, string[]>;
    processing: ComputedRef<boolean>;
    hasErrors: ComputedRef<boolean>;
    clearErrors: (...fields: string[]) => void;
    setError: (field: string, messages: string | string[]) => void;
    getError: (field: string) => string | undefined;
}

export interface FieldContext {
    id: ComputedRef<string>;
    name: ComputedRef<string | undefined>;
    describedBy: ComputedRef<string | undefined>;
    invalid: ComputedRef<boolean>;
    error: ComputedRef<string | undefined>;
}

export const FORM_CONTEXT_KEY: InjectionKey<FormContext> = Symbol('form');
export const FIELD_CONTEXT_KEY: InjectionKey<FieldContext> = Symbol('field');
