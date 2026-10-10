export type JsonPrimitive = string | number | boolean | null;

export type JsonValue =
    | JsonPrimitive
    | JsonValue[]
    | { [key: string]: JsonValue };

export type JsonObject = { [key: string]: JsonValue };

const MAX_DEPTH = 64;

export function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isPlainObject(value: object): boolean {
    const prototype: unknown = Object.getPrototypeOf(value);

    return prototype === Object.prototype || prototype === null;
}

function isJsonAtDepth(value: unknown, depth: number): value is JsonValue {
    if (depth > MAX_DEPTH) {
        return false;
    }

    if (
        value === null ||
        typeof value === 'string' ||
        typeof value === 'boolean'
    ) {
        return true;
    }

    if (typeof value === 'number') {
        return Number.isFinite(value);
    }

    if (Array.isArray(value)) {
        return value.every((item: unknown) => isJsonAtDepth(item, depth + 1));
    }

    if (typeof value !== 'object' || !isPlainObject(value)) {
        return false;
    }

    return Object.values(value).every((item: unknown) =>
        isJsonAtDepth(item, depth + 1),
    );
}

export function isJsonValue(value: unknown): value is JsonValue {
    return isJsonAtDepth(value, 0);
}

export function isJsonObject(value: unknown): value is JsonObject {
    return isRecord(value) && isJsonValue(value);
}
