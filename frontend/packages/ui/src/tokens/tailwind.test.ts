import { readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { __unstable__loadDesignSystem, compile } from 'tailwindcss';
import { describe, expect, it } from 'vite-plus/test';
import { sourceFiles, sourceRoot } from '../testing/sources';

const modulesRoot = resolve(sourceRoot, '..', '..', '..', '..', 'node_modules');

const input = "@import 'tailwindcss';\n@import './tokens.css';\n";

async function loadStylesheet(
    id: string,
    base: string,
): Promise<{ path: string; base: string; content: string }> {
    const path = id.startsWith('.')
        ? resolve(base, id)
        : id === 'tailwindcss'
          ? join(modulesRoot, 'tailwindcss', 'index.css')
          : join(modulesRoot, id.endsWith('.css') ? id : `${id}.css`);

    return {
        path,
        base: dirname(path),
        content: readFileSync(path, 'utf8'),
    };
}

const utilityPrefix =
    /^(?:[a-z-]+(?:\[[^\]]+\])?(?:\/[\w-]+)?:)*(?:bg|text|border|ring|outline|fill|stroke|divide|decoration|shadow|rounded|animate|from|via|to|accent|caret|placeholder|min-h|min-w|max-h|max-w|size|h|w|p|px|py|pt|pb|pl|pr|m|mx|my|mt|mb|ml|mr|gap|gap-x|gap-y|z|top|bottom|left|right|inset|inset-x|inset-y|opacity|duration|translate|grid|flex|font|leading|tracking|underline|order|self|items|justify|overflow|-[mt])-[^\s]+$/;

const candidates = [
    ...new Set(
        sourceFiles()
            .flatMap((file) => readFileSync(file, 'utf8').split(/[\s'"`]+/))
            .map((token) => token.replace(/[,;]+$/, ''))
            .filter((token) => utilityPrefix.test(token)),
    ),
].sort();

describe('Tailwind with the UI tokens', () => {
    it('scans the UI sources for the apps that import the tokens', async () => {
        const compiler = await compile(input, {
            base: sourceRoot,
            loadStylesheet,
        });

        const own = compiler.sources.filter(
            (source) => resolve(source.base) === sourceRoot,
        );

        expect(own.filter((source) => !source.negated)).toHaveLength(1);
        expect(
            own
                .filter((source) => source.negated)
                .map((source) => source.pattern),
        ).toEqual(['./**/*.test.ts', './testing']);
    });
    it('finds a realistic number of class candidates in the components', () => {
        expect(candidates.length).toBeGreaterThan(150);
    });

    it('resolves every utility the components use', async () => {
        const system = await __unstable__loadDesignSystem(input, {
            base: sourceRoot,
            loadStylesheet,
        });
        const css = system.candidatesToCss(candidates);
        const unknown = candidates.filter(
            (_candidate, index) => css[index] === null,
        );

        expect(unknown).toEqual([]);
    });

    it.each([
        ['bg-primary', 'var(--sems-primary)'],
        ['text-primary-fg', 'var(--sems-primary-fg)'],
        ['border-border-subtle', 'var(--sems-border-subtle)'],
        ['bg-danger-bg', 'var(--sems-danger-bg)'],
        ['text-accent-soft-ink', 'var(--sems-accent-soft-ink)'],
        ['bg-scrim', 'var(--sems-scrim)'],
        ['ring-focus', 'var(--sems-focus)'],
        ['rounded-control', '0.5rem'],
        ['rounded-card', '0.75rem'],
        ['shadow-dialog', 'var(--sems-shadow)'],
        ['min-h-tap', '2.75rem'],
        ['size-tap', '2.75rem'],
        ['animate-fade-in', 'sems-fade-in 150ms'],
    ])('generates %s with %s', async (candidate, expected) => {
        const system = await __unstable__loadDesignSystem(input, {
            base: sourceRoot,
            loadStylesheet,
        });
        const [css] = system.candidatesToCss([candidate]);

        expect(css).not.toBeNull();
        expect(css).toContain(expected);
    });

    it('rejects a token that does not exist', async () => {
        const system = await __unstable__loadDesignSystem(input, {
            base: sourceRoot,
            loadStylesheet,
        });

        expect(
            system.candidatesToCss([
                'bg-primry',
                'shadow-modal',
                'min-h-touch',
            ]),
        ).toEqual([null, null, null]);
    });

    it('defines every variable the base layer reads', async () => {
        const compiler = await compile(input, {
            base: sourceRoot,
            loadStylesheet,
        });
        const output = compiler.build([]);

        expect(output).toContain('--color-page: var(--sems-page)');
        expect(output).toContain('--color-fg: var(--sems-fg)');
        expect(output).toContain('--color-focus: var(--sems-focus)');
        expect(output).toContain('--color-fg-muted: var(--sems-fg-muted)');
        expect(output).toMatch(/--font-sans:\s*system-ui/);
    });

    it('emits the theme variables so utilities follow the active theme', async () => {
        const compiler = await compile(input, {
            base: sourceRoot,
            loadStylesheet,
        });
        const output = compiler.build(['bg-primary', 'text-fg']);

        expect(output).toContain('var(--sems-primary)');
        expect(output).toContain('var(--sems-fg)');
        expect(output).toContain("[data-theme='dark']");
        expect(output).toContain('prefers-color-scheme: dark');
    });
});
