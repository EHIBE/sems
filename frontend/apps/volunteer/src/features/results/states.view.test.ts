import { renderToString } from 'vue/server-renderer';
import { createSSRApp } from 'vue';
import { describe, expect, it } from 'vite-plus/test';
import { assignment, at, eventDetail } from '../../testing/fixtures';
import {
    createWorld,
    renderPath,
    signedInGateway,
    textOf,
    type World,
} from '../../testing/world';
import { useEventStore } from '../events/useEventStore';
import { useStatusStore } from '../events/useStatusStore';
import PhotoPicker from './PhotoPicker.vue';
import ReviewPanel from './ReviewPanel.vue';
import { useResultFormStore } from './useResultFormStore';

function worldWith(): World {
    return createWorld(
        signedInGateway({
            volunteer: {
                assignments: async (query) =>
                    query?.bucket === 'today' ? [assignment()] : [],
                event: async () => eventDetail(),
                history: async () => ({
                    items: [],
                    nextCursor: null,
                    latest: at('2026-12-14T13:59:00+08:00'),
                }),
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
            },
        }),
    );
}

async function openForm(
    act: (form: ReturnType<typeof useResultFormStore>) => void = () =>
        undefined,
): Promise<{ html: string; text: string }> {
    return renderPath(worldWith(), '/events/42/result/final', {
        prepare: async (pinia) => {
            await useEventStore(pinia).load(42);
            await useStatusStore(pinia).loadVersions();

            const form = useResultFormStore(pinia);

            await form.open({
                eventId: 42,
                scope: 'final',
                fix: null,
                edit: false,
                resubmit: false,
            });
            act(form);
        },
    });
}

describe('result entry presentation', () => {
    it('offers large rank buttons, one per rank, for each entry', async () => {
        const { html } = await openForm();

        expect(html.match(/data-rank-option="1"/g)).toHaveLength(3);
        expect(html.match(/data-rank-option="3"/g)).toHaveLength(3);
        expect(html).toContain('role="radiogroup"');
        expect(html).toContain('min-h-14 min-w-14');
    });

    it('marks the chosen rank as checked', async () => {
        const { html } = await openForm((form) => {
            form.updateRank(11, 1);
        });

        expect(html).toContain('aria-checked="true"');
        expect(html).toContain('1 of 3 entries ranked.');
    });

    it('says in words when a rank is shared', async () => {
        const { text } = await openForm((form) => {
            form.updateRank(11, 1);
            form.updateRank(12, 2);
            form.updateRank(13, 2);
        });

        expect(text).toContain('Rank 2 is used by 2 entries.');
    });

    it('shows which step the person is on', async () => {
        const { text } = await openForm();

        expect(text).toContain('Step 1 of 2. Enter the result.');
    });

    it('states the edit window on the review step', async () => {
        const { html, text } = await openForm((form) => {
            form.updateRank(11, 1);
            form.updateRank(12, 2);
            form.updateRank(13, 3);
            form.review();
        });

        expect(text).toContain('Step 2 of 2. Check and send.');
        expect(html).toContain('data-testid="edit-window-note"');
        expect(text).toContain('you can change this for 10 minutes');
    });

    it('shows the size of each photo against the limit', async () => {
        const app = createSSRApp(PhotoPicker, {
            photos: [{ id: 'p1', ref: 'blob-1', size: 1_258_291 }],
            queued: 0,
            slots: 2,
            error: null,
            preview: async () => null,
        });
        const text = textOf(await renderToString(app));

        expect(text).toContain('1.2 MB of 1.5 MB');
        expect(text).toContain('2 left.');
    });

    it('says when no photo slot is left', async () => {
        const app = createSSRApp(PhotoPicker, {
            photos: [],
            queued: 3,
            slots: 0,
            error: null,
            preview: async () => null,
        });
        const text = textOf(await renderToString(app));

        expect(text).toContain('No room for more photos.');
    });

    it('lets the person confirm only after ticking the box', async () => {
        const app = createSSRApp(ReviewPanel, {
            rows: [],
            remarks: '',
            photoCount: 0,
            warnings: [],
            checked: false,
            busy: false,
            error: null,
            offline: false,
            verb: 'Send result',
        });
        const html = await renderToString(app);

        expect(html).toMatch(/<button[^>]*disabled[^>]*>[\s\S]*Send result/);
    });
});
