import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import MaintenanceBanner from './MaintenanceBanner.vue';

function render(text: string): Promise<string> {
    return renderToString(createSSRApp(MaintenanceBanner, { text }));
}

describe('MaintenanceBanner', () => {
    it('shows the saved text as escaped words with a label and an icon', async () => {
        const markup = await render('<b>Back</b> at 5 pm');

        expect(markup).toContain('role="status"');
        expect(markup).toContain('data-tone="maintenance"');
        expect(markup).toContain('Maintenance:');
        expect(markup).toContain('&lt;b&gt;Back&lt;/b&gt; at 5 pm');
        expect(markup).not.toContain('<b>Back</b>');
        expect(markup).toContain('aria-hidden="true"');
    });

    it('renders nothing while the banner is off', async () => {
        const markup = await render('');

        expect(markup).not.toContain('pub-banner');
    });
});
