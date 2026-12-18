import type { ComputedRef, InjectionKey } from 'vue';

export interface FormContext {
    errors: Record<string, string | string[]>;
    processing: boolean;
    hasErrors: boolean;
    clearErrors: (...fields: string[]) => void;
    setError: (field: string, value: string | string[]) => void;
}

export interface FieldContext {
    id: ComputedRef<string>;
    name: ComputedRef<string>;
    describedBy: ComputedRef<string | undefined>;
    invalid: ComputedRef<boolean>;
    error: ComputedRef<string | undefined>;
    required: ComputedRef<boolean>;
}

export const FORM_CONTEXT_KEY: InjectionKey<FormContext> = Symbol('form');
export const FIELD_CONTEXT_KEY: InjectionKey<FieldContext> = Symbol('field');
