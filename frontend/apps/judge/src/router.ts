import type { Pinia } from 'pinia';
import {
    createRouter,
    type RouteLocationNormalized,
    type Router,
    type RouterHistory,
} from 'vue-router';
import { guardRedirect, isRouteName } from './features/auth/guards';
import { useSessionStore } from './features/auth/useSessionStore';

function numberParam(route: RouteLocationNormalized, name: string): number {
    return Number(route.params[name]);
}

export function createAppRouter(history: RouterHistory, pinia: Pinia): Router {
    const router = createRouter({
        history,
        routes: [
            {
                path: '/login',
                name: 'login',
                component: () => import('./features/auth/LoginView.vue'),
            },
            {
                path: '/privacy',
                name: 'privacy',
                component: () => import('./features/auth/PrivacyView.vue'),
            },
            {
                path: '/install',
                name: 'install',
                component: () => import('./features/auth/InstallGuideView.vue'),
            },
            {
                path: '/',
                name: 'home',
                component: () => import('./features/rounds/HomeView.vue'),
                props: (route) => ({ list: route.query['list'] === '1' }),
            },
            {
                path: '/rounds/:roundId(\\d+)',
                name: 'round',
                component: () => import('./features/rounds/RoundView.vue'),
                props: (route) => ({ roundId: numberParam(route, 'roundId') }),
            },
            {
                path: '/rounds/:roundId(\\d+)/entries/:entryId(\\d+)',
                name: 'entry',
                component: () => import('./features/rounds/EntryView.vue'),
                props: (route) => ({
                    roundId: numberParam(route, 'roundId'),
                    entryId: numberParam(route, 'entryId'),
                }),
            },
            {
                path: '/rounds/:roundId(\\d+)/review',
                name: 'review',
                component: () => import('./features/rounds/ReviewView.vue'),
                props: (route) => ({ roundId: numberParam(route, 'roundId') }),
            },
            {
                path: '/queue',
                name: 'outbox',
                component: () => import('./features/outbox/OutboxView.vue'),
            },
            {
                path: '/account',
                name: 'account',
                component: () => import('./features/auth/AccountView.vue'),
            },
            {
                path: '/:pathMatch(.*)*',
                name: 'not-found',
                component: () => import('./shared/chrome/NotFoundView.vue'),
            },
        ],
        scrollBehavior: () => ({ top: 0 }),
    });

    router.beforeEach((to) => {
        const session = useSessionStore(pinia);
        const name = isRouteName(to.name) ? to.name : 'not-found';
        const redirect = guardRedirect(session.guardState, name, to.fullPath);

        if (redirect === null) {
            return true;
        }

        if (redirect.name === 'login') {
            return redirect.redirect === null || redirect.redirect === '/'
                ? { name: 'login' }
                : { name: 'login', query: { redirect: redirect.redirect } };
        }

        return { name: redirect.name };
    });

    return router;
}
