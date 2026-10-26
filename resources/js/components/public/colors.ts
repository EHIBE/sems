import type { ColorTokens } from './types';

const HEX = /^#[0-9a-fA-F]{6}$/;

const BLACK = '#000000';
const WHITE = '#FFFFFF';

export const MINIMUM_TEXT_CONTRAST = 4.5;

export function safeHex(value: string | null | undefined): string | null {
    return typeof value === 'string' && HEX.test(value)
        ? value.toUpperCase()
        : null;
}

function channel(hex: string, start: number): number {
    const value = Number.parseInt(hex.slice(start, start + 2), 16) / 255;

    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
}

export function luminance(hex: string): number {
    return (
        0.2126 * channel(hex, 1) +
        0.7152 * channel(hex, 3) +
        0.0722 * channel(hex, 5)
    );
}

export function contrastRatio(first: string, second: string): number {
    const one = luminance(first);
    const two = luminance(second);

    return (Math.max(one, two) + 0.05) / (Math.min(one, two) + 0.05);
}

export function readableText(
    fill: string | null,
    preferred: string | null,
): string | null {
    const background = safeHex(fill);

    if (background === null) {
        return null;
    }

    const wanted = safeHex(preferred);

    if (
        wanted !== null &&
        contrastRatio(background, wanted) >= MINIMUM_TEXT_CONTRAST
    ) {
        return wanted;
    }

    return contrastRatio(background, BLACK) >= contrastRatio(background, WHITE)
        ? BLACK
        : WHITE;
}

export type ChipPaint = {
    backgroundColor?: string;
    color?: string;
    borderColor?: string;
};

export function chipPaint(
    fill: string | null,
    text: string | null,
    outline: string | null,
): ChipPaint {
    const background = safeHex(fill);
    const edge = safeHex(outline);

    if (background === null) {
        return edge === null ? {} : { borderColor: edge };
    }

    const paint: ChipPaint = {
        backgroundColor: background,
        color: readableText(background, text) ?? BLACK,
    };

    if (edge !== null) {
        paint.borderColor = edge;
    }

    return paint;
}

export type StripePaint = {
    backgroundColor: string;
    borderColor?: string;
};

export function stripePaint(
    colors: ColorTokens | null,
): StripePaint | undefined {
    if (colors === null) {
        return undefined;
    }

    const background = safeHex(colors.fill);

    if (background === null) {
        return undefined;
    }

    const edge = safeHex(colors.outline);

    return edge === null
        ? { backgroundColor: background }
        : { backgroundColor: background, borderColor: edge };
}
