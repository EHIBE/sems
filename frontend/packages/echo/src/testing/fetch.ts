export function urlOf(input: Parameters<typeof fetch>[0]): string {
    if (typeof input === 'string') {
        return input;
    }

    return input instanceof URL ? input.href : input.url;
}

export function bodyText(init: RequestInit | undefined): string {
    const body = init?.body;

    return typeof body === 'string' ? body : '';
}
