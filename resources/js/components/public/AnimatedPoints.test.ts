import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vitest';
import AnimatedPoints from './AnimatedPoints.vue';

describe('AnimatedPoints', () => {
    it('renders the final value on the server so it is visible without scripts', async () => {
        const markup = await renderToString(
            createSSRApp(AnimatedPoints, { value: 26.3 }),
        );

        expect(markup).toContain('data-points');
        expect(markup).toContain('26.3');
    });
});
