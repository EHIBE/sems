const UUID_V4 =
    /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export interface UuidSource {
    randomUUID?: () => string;
    getRandomValues: <T extends ArrayBufferView>(array: T) => T;
}

export function isUuidV4(value: string): boolean {
    return UUID_V4.test(value);
}

function fromRandomBytes(source: UuidSource): string {
    const bytes = new Uint8Array(16);
    source.getRandomValues(bytes);

    const view = new DataView(bytes.buffer);
    view.setUint8(6, (view.getUint8(6) & 0x0f) | 0x40);
    view.setUint8(8, (view.getUint8(8) & 0x3f) | 0x80);

    const hex = Array.from(bytes, (byte) =>
        byte.toString(16).padStart(2, '0'),
    ).join('');

    return [
        hex.slice(0, 8),
        hex.slice(8, 12),
        hex.slice(12, 16),
        hex.slice(16, 20),
        hex.slice(20, 32),
    ].join('-');
}

export function newUuid(source: UuidSource = globalThis.crypto): string {
    if (typeof source.randomUUID === 'function') {
        return source.randomUUID();
    }

    return fromRandomBytes(source);
}
