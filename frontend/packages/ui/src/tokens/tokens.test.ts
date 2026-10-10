import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vite-plus/test';
import { sourceFiles } from '../testing/sources';

const css = readFileSync(
    join(dirname(fileURLToPath(import.meta.url)), '..', 'tokens.css'),
    'utf8',
);

function blockAfter(source: string, marker: string): string {
    const start = source.indexOf(marker);

    if (start === -1) {
        throw new Error(`Marker not found: ${marker}`);
    }

    const open = source.indexOf('{', start);
    let depth = 0;

    for (let index = open; index < source.length; index += 1) {
        if (source[index] === '{') {
            depth += 1;
        }

        if (source[index] === '}') {
            depth -= 1;
        }

        if (depth === 0) {
            return source.slice(open + 1, index);
        }
    }

    throw new Error(`Unbalanced block: ${marker}`);
}

function declarations(block: string): Map<string, string> {
    return new Map(
        Array.from(
            block.matchAll(/(--tb-[\w-]+)\s*:\s*([^;]+);/g),
            (match): [string, string] => [
                match[1] ?? '',
                (match[2] ?? '').trim(),
            ],
        ),
    );
}

const light = declarations(blockAfter(css, ':root {'));
const darkByMedia = declarations(
    blockAfter(
        blockAfter(css, '@media (prefers-color-scheme: dark)'),
        ":root:not([data-theme='light'])",
    ),
);
const darkByAttribute = declarations(
    blockAfter(css, ":root[data-theme='dark']"),
);

function channel(value: number): number {
    const scaled = value / 255;

    return scaled <= 0.03928
        ? scaled / 12.92
        : ((scaled + 0.055) / 1.055) ** 2.4;
}

function luminance(hex: string): number {
    const match = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(hex);

    if (match === null) {
        throw new Error(`Not a hex colour: ${hex}`);
    }

    const [red, green, blue] = [match[1], match[2], match[3]].map((part) =>
        channel(Number.parseInt(part ?? '0', 16)),
    );

    return 0.2126 * (red ?? 0) + 0.7152 * (green ?? 0) + 0.0722 * (blue ?? 0);
}

function contrast(foreground: string, background: string): number {
    const lighter = Math.max(luminance(foreground), luminance(background));
    const darker = Math.min(luminance(foreground), luminance(background));

    return (lighter + 0.05) / (darker + 0.05);
}

type Pair = [foreground: string, background: string, minimum: number];

const textPairs: Pair[] = [
    ['fg', 'page', 4.5],
    ['fg', 'surface', 4.5],
    ['fg', 'surface-raised', 4.5],
    ['fg', 'sunken', 4.5],
    ['fg-muted', 'page', 4.5],
    ['fg-muted', 'surface', 4.5],
    ['fg-muted', 'surface-raised', 4.5],
    ['fg-muted', 'sunken', 4.5],
    ['primary-fg', 'primary', 4.5],
    ['primary-fg', 'primary-hover', 4.5],
    ['primary', 'page', 4.5],
    ['primary', 'surface-raised', 4.5],
    ['primary', 'sunken', 4.5],
    ['accent-fg', 'accent', 4.5],
    ['accent-ink', 'page', 4.5],
    ['accent-ink', 'surface-raised', 4.5],
    ['danger-fg', 'danger', 4.5],
    ['danger-fg', 'danger-hover', 4.5],
    ['danger', 'page', 4.5],
    ['danger', 'surface-raised', 4.5],
    ['success-ink', 'success-bg', 4.5],
    ['warning-ink', 'warning-bg', 4.5],
    ['danger-ink', 'danger-bg', 4.5],
    ['info-ink', 'info-bg', 4.5],
    ['neutral-ink', 'neutral-bg', 4.5],
    ['accent-soft-ink', 'accent-bg', 4.5],
];

const componentPairs: Pair[] = [
    ['border', 'page', 3],
    ['border', 'surface', 3],
    ['border', 'surface-raised', 3],
    ['focus', 'page', 3],
    ['focus', 'surface', 3],
    ['focus', 'surface-raised', 3],
    ['focus', 'sunken', 3],
    ['primary', 'page', 3],
    ['danger', 'page', 3],
    ['danger', 'surface-raised', 3],
];

const themes: [string, Map<string, string>][] = [
    ['light', light],
    ['dark (system preference)', darkByMedia],
    ['dark (manual)', darkByAttribute],
];

function colour(tokens: Map<string, string>, name: string): string {
    const value = tokens.get(`--tb-${name}`);

    if (value === undefined) {
        throw new Error(`Missing token --tb-${name}`);
    }

    return value;
}

describe('theme token sets', () => {
    it('defines the same tokens in light and dark', () => {
        expect([...darkByAttribute.keys()].sort()).toEqual(
            [...light.keys()].sort(),
        );
    });

    it('keeps the system dark block identical to the manual dark block', () => {
        expect(darkByMedia).toEqual(darkByAttribute);
    });

    it('overrides every colour in dark', () => {
        const unchanged = [...light.entries()]
            .filter(([name, value]) => darkByAttribute.get(name) === value)
            .map(([name]) => name);

        expect(unchanged.sort()).toEqual(['--tb-accent-fg']);
    });

    it('maps every token to a Tailwind theme variable', () => {
        const theme = blockAfter(css, '@theme inline');
        const mapped = Array.from(
            theme.matchAll(/--color-[\w-]+:\s*var\((--tb-[\w-]+)\)/g),
            (match) => match[1] ?? '',
        );

        const colourTokens = [...light.keys()].filter(
            (name) => name !== '--tb-shadow',
        );

        expect(mapped.sort()).toEqual(colourTokens.sort());
        expect(theme).toContain('var(--tb-shadow)');
    });

    it('uses the brand green for primary and the documented ink and dark values', () => {
        expect(colour(light, 'primary')).toBe('#0b5d33');
        expect(colour(light, 'fg')).toBe('#111827');
        expect(colour(light, 'fg-muted')).toBe('#4b5563');
        expect(colour(light, 'border')).toBe('#6b7280');
        expect(colour(light, 'accent')).toBe('#d99625');
        expect(colour(darkByAttribute, 'page')).toBe('#0f1511');
        expect(colour(darkByAttribute, 'fg')).toBe('#e8ede9');
        expect(colour(darkByAttribute, 'fg-muted')).toBe('#a7b3ab');
        expect(colour(darkByAttribute, 'primary')).toBe('#3dbe7a');
        expect(colour(darkByAttribute, 'accent')).toBe('#e8b04a');
    });
});

describe.each(themes)(
    'WCAG 2.2 AA contrast in the %s theme',
    (_name, tokens) => {
        it.each(textPairs)(
            'text %s on %s reaches %s:1',
            (foreground, background, minimum) => {
                expect(
                    contrast(
                        colour(tokens, foreground),
                        colour(tokens, background),
                    ),
                ).toBeGreaterThanOrEqual(minimum);
            },
        );

        it.each(componentPairs)(
            'component %s against %s reaches %s:1',
            (foreground, background, minimum) => {
                expect(
                    contrast(
                        colour(tokens, foreground),
                        colour(tokens, background),
                    ),
                ).toBeGreaterThanOrEqual(minimum);
            },
        );
    },
);

describe('contrast helper', () => {
    it('matches the ratios published in docs/16', () => {
        expect(contrast('#111827', '#ffffff')).toBeCloseTo(17.74, 1);
        expect(contrast('#4b5563', '#ffffff')).toBeCloseTo(7.56, 1);
        expect(contrast('#6b7280', '#ffffff')).toBeCloseTo(4.83, 1);
        expect(contrast('#0b5d33', '#ffffff')).toBeCloseTo(7.99, 1);
        expect(contrast('#e8ede9', '#0f1511')).toBeCloseTo(15.6, 1);
    });
});

describe('base layer', () => {
    it('respects reduced motion and draws a visible focus ring', () => {
        expect(css).toContain('@media (prefers-reduced-motion: reduce)');
        expect(css).toContain(':focus-visible');
        expect(css).toContain('outline: 3px solid var(--color-focus)');
    });

    it('uses the system font stack and requests no web fonts', () => {
        expect(css).toContain('system-ui');
        expect(css).not.toMatch(/@font-face|fonts\.googleapis|url\(/);
    });
});

describe('component sources', () => {
    const files = sourceFiles().map((file) => ({
        file,
        text: readFileSync(file, 'utf8'),
    }));

    function offendersOf(pattern: RegExp): string[] {
        return files.flatMap(({ file, text }) =>
            Array.from(
                text.matchAll(pattern),
                (match) => `${file}: ${match[0]}`,
            ),
        );
    }

    it('scans the components', () => {
        expect(files.length).toBeGreaterThan(40);
    });

    it('hard-codes no colour value', () => {
        expect(
            offendersOf(
                /(?<![&\w-])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})\b|\b(?:rgb|rgba|hsl|hsla|oklch|oklab|lab|lch|hwb)\(/g,
            ),
        ).toEqual([]);
    });

    it('uses no Tailwind palette colour, only the tokens', () => {
        expect(
            offendersOf(
                /\b(?:bg|text|border|ring|fill|stroke|divide|outline|from|to|via|decoration|accent|caret|placeholder|shadow)-(?:(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-\d{2,3}|white|black)\b/g,
            ),
        ).toEqual([]);
    });

    it('never uses an arbitrary colour value', () => {
        expect(
            offendersOf(
                /\b(?:bg|text|border|ring|fill|stroke|divide|outline|shadow)-\[(?:#|rgb|hsl|oklch|color:)/g,
            ),
        ).toEqual([]);
    });

    it('relies on tokens instead of the dark variant', () => {
        expect(offendersOf(/["'\s]dark:[\w[]/g)).toEqual([]);
    });

    it('never injects raw HTML', () => {
        expect(
            offendersOf(/v-html|innerHTML|outerHTML|insertAdjacentHTML/g),
        ).toEqual([]);
    });

    it('requests no remote asset', () => {
        expect(offendersOf(/https?:\/\/(?!www\.w3\.org)[^\s"'`)]+/g)).toEqual(
            [],
        );
    });

    it('carries no code comments', () => {
        expect(offendersOf(/(?<![:"'\w])\/\/\s|\/\*|<!--/g)).toEqual([]);
    });
});
