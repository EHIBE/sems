import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { describe, expect, it } from 'vite-plus/test';
import { LEGACY_THEME_STORAGE_KEY, THEME_STORAGE_KEY } from './theme';

const repository = new URL('../../../../../', import.meta.url);

function read(path: string): string {
    return readFileSync(new URL(path, repository), 'utf8');
}

const script = read('public/theme-init.js');
const copies = [
    'frontend/apps/volunteer/public/theme-init.js',
    'frontend/apps/judge/public/theme-init.js',
];

class FakeStorage {
    readonly values: Map<string, string>;
    readonly blocked: boolean;

    constructor(initial: Record<string, string> = {}, blocked = false) {
        this.values = new Map(Object.entries(initial));
        this.blocked = blocked;
    }

    getItem(key: string): string | null {
        if (this.blocked) {
            throw new Error('blocked');
        }

        return this.values.get(key) ?? null;
    }

    setItem(key: string, value: string): void {
        this.values.set(key, value);
    }

    removeItem(key: string): void {
        this.values.delete(key);
    }
}

class FakeElement {
    readonly attributes: Map<string, string>;

    constructor(attributes: Record<string, string> = {}) {
        this.attributes = new Map(Object.entries(attributes));
    }

    getAttribute(name: string): string | null {
        return this.attributes.get(name) ?? null;
    }

    setAttribute(name: string, value: string): void {
        this.attributes.set(name, value);
    }
}

function run(storage: FakeStorage): {
    root: FakeElement;
    metas: FakeElement[];
} {
    const root = new FakeElement();
    const metas = [
        new FakeElement({
            content: '#0b5d33',
            'data-light': '#0b5d33',
            'data-dark': '#0e3f26',
        }),
        new FakeElement({ content: '#0e3f26' }),
    ];
    const document = {
        documentElement: root,
        querySelectorAll: (selector: string): FakeElement[] =>
            selector === 'meta[name="theme-color"]' ? metas : [],
    };
    runInNewContext(script, { window: { localStorage: storage }, document });

    return { root, metas };
}

function tokenValue(theme: 'light' | 'dark', token: string): string {
    const palette = read('frontend/packages/ui/src/palette.css');
    const marker = theme === 'light' ? ':root {' : ":root[data-theme='dark'] {";
    const block = palette.slice(palette.indexOf(marker));
    const match = new RegExp(`--sems-${token}:\\s*(#[0-9a-f]{6});`).exec(block);

    return (match?.[1] ?? '').toUpperCase();
}

function metaColours(html: string): string[] {
    return Array.from(
        html.matchAll(
            /<meta\s+name="theme-color"[^>]*data-light="(#[0-9A-F]{6})"[^>]*data-dark="(#[0-9A-F]{6})"/g,
        ),
        (match) => `${match[1] ?? ''} ${match[2] ?? ''}`,
    );
}

describe('theme pre-paint script', () => {
    it('is one script, copied byte for byte into both apps', () => {
        for (const copy of copies) {
            expect(read(copy)).toBe(script);
        }
    });

    it('uses the shared storage key and the legacy public page key', () => {
        expect(script).toContain(`'${THEME_STORAGE_KEY}'`);
        expect(script).toContain(`'${LEGACY_THEME_STORAGE_KEY}'`);
    });

    it('applies a stored choice and the matching theme colour before paint', () => {
        const { root, metas } = run(
            new FakeStorage({ [THEME_STORAGE_KEY]: 'dark' }),
        );

        expect(root.getAttribute('data-theme')).toBe('dark');
        expect(metas[0]?.getAttribute('content')).toBe('#0e3f26');
        expect(metas[1]?.getAttribute('content')).toBe('#0e3f26');
    });

    it('moves a legacy public page choice to the shared key once', () => {
        const storage = new FakeStorage({
            [LEGACY_THEME_STORAGE_KEY]: 'light',
        });
        const { root } = run(storage);

        expect(root.getAttribute('data-theme')).toBe('light');
        expect(storage.values.get(THEME_STORAGE_KEY)).toBe('light');
        expect(storage.values.has(LEGACY_THEME_STORAGE_KEY)).toBe(false);
    });

    it('leaves the system choice, forged values and blocked storage alone', () => {
        const system = run(new FakeStorage({ [THEME_STORAGE_KEY]: 'system' }));
        const forged = run(
            new FakeStorage({ [THEME_STORAGE_KEY]: '"><img src=x>' }),
        );
        const blocked = run(new FakeStorage({}, true));

        for (const result of [system, forged, blocked]) {
            expect(result.root.getAttribute('data-theme')).toBeNull();
            expect(result.metas[0]?.getAttribute('content')).toBe('#0b5d33');
        }
    });

    it('loads before the app scripts on every surface', () => {
        const blade = read('resources/views/app.blade.php');
        const volunteer = read('frontend/apps/volunteer/index.html');
        const judge = read('frontend/apps/judge/index.html');

        expect(blade.indexOf('/theme-init.js')).toBeLessThan(
            blade.indexOf('@vite'),
        );
        expect(blade).not.toContain('$appearance');

        for (const html of [volunteer, judge]) {
            expect(html).toContain('src="%BASE_URL%theme-init.js?v=3"');
            expect(html.indexOf('theme-init.js')).toBeLessThan(
                html.indexOf('/src/main.ts'),
            );
        }
    });

    it('takes every theme colour from the palette tokens', () => {
        const field = /--sems-infield:\s*(#[0-9a-f]{6});/.exec(
            read('frontend/packages/ui/src/scoreboard.css'),
        )?.[1];
        const pwa = `${tokenValue('light', 'infield')} ${(field ?? '').toUpperCase()}`;
        const solids = Array.from(
            read('resources/js/components/public/public-theme.css').matchAll(
                /--pub-solid:\s*(#[0-9a-f]{6});/g,
            ),
            (match) => (match[1] ?? '').toUpperCase(),
        );
        const publicPages = `${solids[1] ?? ''} ${solids[0] ?? ''}`;

        expect(metaColours(read('resources/views/app.blade.php'))).toEqual([
            publicPages,
            publicPages,
        ]);
        expect(metaColours(read('frontend/apps/volunteer/index.html'))).toEqual(
            [pwa, pwa],
        );
        expect(metaColours(read('frontend/apps/judge/index.html'))).toEqual([
            pwa,
            pwa,
        ]);
    });
});
