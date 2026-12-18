import { toRaw } from 'vue';

export function cloneDeep<T>(value: T): T {
    function unwrap(current: unknown, seen: WeakMap<object, unknown>): unknown {
        const raw = toRaw(current);

        if (raw === null || typeof raw !== 'object') {
            return raw;
        }

        if (raw instanceof Date) {
            return new Date(raw.getTime());
        }

        if (typeof Blob !== 'undefined' && raw instanceof Blob) {
            return raw;
        }

        const cached = seen.get(raw);

        if (cached !== undefined) {
            return cached;
        }

        const result: unknown[] | Record<string, unknown> = Array.isArray(raw) ? [] : {};

        seen.set(raw, result);

        for (const key of Object.keys(raw)) {
            (result as Record<string, unknown>)[key] = unwrap((raw as Record<string, unknown>)[key], seen);
        }

        return result;
    }

    return structuredClone(unwrap(value, new WeakMap())) as T;
}

export function isEqual(left: unknown, right: unknown): boolean {
    if (Object.is(left, right)) {
        return true;
    }

    if (left instanceof Date && right instanceof Date) {
        return left.getTime() === right.getTime();
    }

    if (Array.isArray(left) && Array.isArray(right)) {
        return left.length === right.length && left.every((value, index) => isEqual(value, right[index]));
    }

    if (
        left !== null &&
        right !== null &&
        typeof left === 'object' &&
        typeof right === 'object' &&
        !Array.isArray(left) &&
        !Array.isArray(right)
    ) {
        const leftRecord = left as Record<string, unknown>;
        const rightRecord = right as Record<string, unknown>;
        const leftKeys = Object.keys(leftRecord);
        const rightKeys = Object.keys(rightRecord);

        return (
            leftKeys.length === rightKeys.length &&
            leftKeys.every((key) => Object.hasOwn(rightRecord, key) && isEqual(leftRecord[key], rightRecord[key]))
        );
    }

    return false;
}
