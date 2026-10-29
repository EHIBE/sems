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
    it('reads place by place like the sheet, with a large team button per place', async () => {
        const { html, text } = await openForm();

        expect(html.match(/data-place="[0-9]"/g)).toHaveLength(3);
        expect(html.match(/data-rank-option="1"/g)).toHaveLength(3);
        expect(html.match(/data-rank-option="3"/g)).toHaveLength(3);
        expect(html.match(/aria-pressed="false"/g)).toHaveLength(9);
        expect(html).toContain('role="group"');
        expect(html).toContain('min-h-14 min-w-14');
        expect(text).toContain('Tap the team that finished 1st.');
        expect(html).toMatch(/data-place="1"[^>]*data-next="true"/);
    });

    it('marks the chosen team on its place and moves on to the next place', async () => {
        const { html, text } = await openForm((form) => {
            form.updateRank(11, 1);
        });

        expect(html.match(/aria-pressed="true"/g)).toHaveLength(1);
        expect(html).toContain('BC Red Lions, 2nd place. Now 1st, tap to move');
        expect(html).toMatch(/data-place="2"[^>]*data-next="true"/);
        expect(text).toContain('1 of 3 entries ranked.');
    });

    it('shows a tie on one place and explains the skipped place', async () => {
        const { text } = await openForm((form) => {
            form.updateRank(11, 1);
            form.updateRank(12, 1);
        });

        expect(text).toContain('No team. The tie above uses this place.');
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
        expect(html).toContain('data-testid="send-hint"');
        expect(html).toContain('aria-describedby="send-hint"');
        expect(textOf(html)).toContain('Tick the box above to send.');
    });

    it('drops the reason line once the box is ticked and states the edit window once', async () => {
        const app = createSSRApp(ReviewPanel, {
            rows: [],
            remarks: '',
            photoCount: 1,
            warnings: [],
            checked: true,
            busy: false,
            error: null,
            offline: false,
            verb: 'Send result',
        });
        const text = textOf(await renderToString(app));

        expect(text).not.toContain('Tick the box above');
        expect(text.match(/10 minutes/g)).toHaveLength(1);
        expect(text).not.toMatch(/cannot take/i);
    });
});
