export type TokenProvider = {
    get(): string | null;
    clear(): void;
};

export type MemoryTokenProvider = TokenProvider & {
    set(token: string | null): void;
};

export function createMemoryTokenProvider(
    initial: string | null = null,
): MemoryTokenProvider {
    let current: string | null = initial;

    return {
        get: () => current,
        set: (token) => {
            current = token;
        },
        clear: () => {
            current = null;
        },
    };
}
