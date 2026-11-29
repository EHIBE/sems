import { describe, expect, it } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { renderToString } from 'vue/server-renderer';
import { inlineTextOf, textOf } from '../../testing/world';
import type { ScopeState } from './scope';
import ScopeCard from './ScopeCard.vue';

const empty = { render: () => null };

function state(overrides: Partial<ScopeState> = {}): ScopeState {
    return {
        key: 'final',
        roundId: null,
        label: 'Final ranking',
        round: null,
        status: 'sent',
        reason: null,
        source: 'device',
        versionNumber: 2,
        queuedUuid: null,
        canEnter: false,
        canResubmit: false,
        edit: null,
        submittedByOther: false,
        ...overrides,
    };
}

async function renderCard(scope: ScopeState): Promise<string> {
    const router = createRouter({
        history: createMemoryHistory(),
        routes: [
            { path: '/', name: 'home', component: empty },
            {
                path: '/events/:eventId/result/:scope',
                name: 'result',
                component: empty,
            },
            { path: '/queue', name: 'outbox', component: empty },
        ],
    });
    const app = createSSRApp({
        render: () =>
            h('ul', [
                h(ScopeCard, {
                    eventId: 42,
                    state: scope,
                    now: new Date('2026-12-14T14:00:00+08:00'),
                }),
            ]),
    });

    app.use(router);
    await router.push('/');
    await router.isReady();

    return renderToString(app);
}

describe('scope card', () => {
    it('writes the version line without a space before the comma', async () => {
        const html = await renderCard(state());

        expect(inlineTextOf(html, 'version-line')).toBe(
            'Version 2, on this device',
        );
        expect(inlineTextOf(html, 'version-line')).not.toMatch(/ [,.]/);
    });

    it('shows the result path with COA verification in progress once sent', async () => {
        const html = await renderCard(state({ status: 'under_review' }));

        expect(html).toContain('aria-label="Result path for Final ranking"');
        expect(html).toMatch(/data-step="2"[^>]*data-state="active"/);
        expect(textOf(html)).toContain('Released, not yet');
    });

    it('leaves every checkpoint ahead for a result not sent yet', async () => {
        const html = await renderCard(
            state({
                status: 'not_submitted',
                source: 'none',
                versionNumber: null,
                canEnter: true,
            }),
        );

        expect(textOf(html)).toContain('Not sent yet');
        expect(html).toMatch(/data-step="1"[^>]*data-state="upcoming"/);
        expect(html).not.toContain('data-state="active"');
        expect(html).not.toContain('data-state="complete"');
        expect(html).toMatch(
            /href="\/events\/42\/result\/final"[^>]*[\s"]w-full[\s"]/,
        );
    });

    it('shows no path for a rejected result and quotes the reason in a box', async () => {
        const html = await renderCard(
            state({
                status: 'rejected',
                source: 'server',
                reason: 'Rank 2 and 3 are swapped',
            }),
        );

        expect(html).not.toContain('Result path');
        expect(inlineTextOf(html, 'reason')).toBe(
            "COA's reason: Rank 2 and 3 are swapped",
        );
        expect(html).not.toMatch(/border-l-\d/);
    });
});
