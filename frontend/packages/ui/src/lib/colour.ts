const HEX_COLOUR = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i;

export function sanitizeHexColour(
    value: string | null | undefined,
): string | null {
    if (value === null || value === undefined) {
        return null;
    }

    const trimmed = value.trim();

    if (!HEX_COLOUR.test(trimmed)) {
        return null;
    }

    return trimmed.replace(/^#(.)(.)(.)$/, '#$1$1$2$2$3$3').toLowerCase();
}
