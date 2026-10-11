import { createSSRApp, defineComponent, h } from 'vue';
import { createMemoryHistory, createRouter, RouterView } from 'vue-router';
import { renderToString } from 'vue/server-renderer';
import { describe, expect, it } from 'vite-plus/test';
import { useRouteFailure, type RouteFailure } from './useRouteFailure';

async function boot(fail: { value: boolean }): Promise<{
    failure: RouteFailure;
    push: (path: string) => Promise<void>;
}> {
    let captured: RouteFailure | null = null;
    const router = createRouter({
        history: createMemoryHistory(),
        routes: [
            { path: '/', component: { render: () => h('p', 'home') } },
            { path: '/other', component: { render: () => h('p', 'other') } },
            {
                path: '/next',
                component: () =>
                    fail.value
                        ? Promise.reject(new Error('chunk failed'))
                        : Promise.resolve({ render: () => h('p', 'next') }),
            },
        ],
    });
    const root = defineComponent({
        setup() {
            captured = useRouteFailure();

            return () => h(RouterView);
        },
    });
    const app = createSSRApp(root);

    app.use(router);
    await router.push('/');
    await router.isReady();
    await renderToString(app);

    if (captured === null) {
        throw new Error('The composable did not run.');
    }

    return {
        failure: captured,
        push: async (path) => {
            await router.push(path).catch(() => undefined);
        },
    };
}

describe('route failure', () => {
    it('remembers the screen that could not load and retries it', async () => {
        const fail = { value: true };
        const { failure, push } = await boot(fail);

        expect(failure.failedPath.value).toBeNull();

        await push('/next');

        expect(failure.failedPath.value).toBe('/next');

        fail.value = false;
        await failure.retry();

        expect(failure.failedPath.value).toBeNull();
    });

    it('clears the failure after a later successful navigation', async () => {
        const fail = { value: true };
        const { failure, push } = await boot(fail);

        await push('/next');
        fail.value = false;
        await push('/other');

        expect(failure.failedPath.value).toBeNull();
    });
});
