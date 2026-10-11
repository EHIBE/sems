import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import { ranks, result, snapshotFixture } from './fixtures';
import ResultTicker from './ResultTicker.vue';

const NOW = Date.parse('2026-12-14T17:00:00+08:00');
const departments = Object.fromEntries(
    snapshotFixture().standings.map((entry) => [
        entry.department.code,
        entry.department,
    ]),
);

async function render(count: number): Promise<string> {
    const results = Array.from({ length: count }, (_, index) =>
        result(`Event ${index + 1}`, '2026-12-14T16:05:00+08:00', {
            ranks: ranks('BC', 'CEAT', 'CEAS', 'SHS'),
        }),
    );

    return renderToString(
        createSSRApp(ResultTicker, { results, departments, nowMs: NOW }),
    );
}

describe('ResultTicker', () => {
    it('scrolls three or more results and repeats them for a seamless loop', async () => {
        const markup = await render(3);

        expect(markup).toContain('pub-ticker-animated');
        expect(markup.match(/<ul class="pub-ticker-list"/g)).toHaveLength(2);
        expect(markup.match(/aria-hidden="true"/g)).toHaveLength(1);
        expect(markup).toContain('Pause');
        expect(markup).toContain('Event 3');
    });

    it('keeps fewer than three results static with no copy and no pause control', async () => {
        const markup = await render(2);

        expect(markup).toContain('pub-ticker-static');
        expect(markup).not.toContain('pub-ticker-animated');
        expect(markup).not.toContain('aria-hidden="true"');
        expect(markup).not.toContain('Pause');
    });

    it('shows only the top three ranks of each result and the release time', async () => {
        const markup = await render(1);

        expect(markup).toContain('>BC<');
        expect(markup).toContain('>CEAS<');
        expect(markup).not.toContain('>SHS<');
        expect(markup).toContain('datetime="2026-12-14T16:05:00+08:00"');
    });
});
