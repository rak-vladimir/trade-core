type ErrorValue = string | string[];

function getPathValue(source: unknown, path: string): unknown {
    let value = source;

    for (const segment of path.split('.')) {
        if (Array.isArray(value)) {
            const index = Number(segment);

            if (!Number.isInteger(index) || index < 0) {
                return undefined;
            }

            value = value[index];
        } else if (value !== null && typeof value === 'object' && Object.hasOwn(value, segment)) {
            value = (value as Record<string, unknown>)[segment];
        } else {
            return undefined;
        }
    }

    return value;
}

function isErrorValue(value: unknown): value is ErrorValue {
    return typeof value === 'string' || (Array.isArray(value) && value.every((item) => typeof item === 'string'));
}

export function getError(errors: Record<string, unknown>, path: string): ErrorValue | undefined {
    const direct = errors[path];

    if (isErrorValue(direct)) {
        return direct;
    }

    const nested = getPathValue(errors, path);

    if (isErrorValue(nested)) {
        return nested;
    }

    const genericPath = path
        .split('.')
        .filter((segment) => !/^\d+$/.test(segment))
        .join('.');

    if (genericPath === path) {
        return undefined;
    }

    const generic = errors[genericPath] ?? getPathValue(errors, genericPath);

    return isErrorValue(generic) ? generic : undefined;
}
