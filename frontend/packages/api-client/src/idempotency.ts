const UUID_V4 =
    /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export type RandomBytes = (target: Uint8Array) => Uint8Array;

const cryptoRandom: RandomBytes = (target) =>
    globalThis.crypto.getRandomValues(target);

export function isUuidV4(value: string): boolean {
    return UUID_V4.test(value);
}

export function newIdempotencyKey(random: RandomBytes = cryptoRandom): string {
    const bytes = random(new Uint8Array(16));
    const versioned = Uint8Array.from(bytes);

    versioned[6] = ((versioned[6] ?? 0) & 0x0f) | 0x40;
    versioned[8] = ((versioned[8] ?? 0) & 0x3f) | 0x80;

    const hex = Array.from(versioned, (byte) =>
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
