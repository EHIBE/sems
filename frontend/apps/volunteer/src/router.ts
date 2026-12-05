import type { Pinia } from 'pinia';
import {
    createRouter,
    type RouteLocationNormalized,
    type Router,
    type RouterHistory,
} from 'vue-router';
import { guardRedirect, isRouteName } from './features/auth/guards';
import { useSessionStore } from './features/auth/useSessionStore';
import { lazyView } from './shared/lazyView';

function numberParam(route: RouteLocationNormalized): number {
    return Number(route.params['eventId']);
}

function textQuery(route: RouteLocationNormalized, key: string): string | null {
    const value = route.query[key];

    return typeof value === 'string' && value !== '' ? value : null;
}

export function createAppRouter(history: RouterHistory, pinia: Pinia): Router {
    const router = createRouter({
        history,
        routes: [
            {
                path: '/login',
                name: 'login',
                component: lazyView(
                    () => import('./features/auth/LoginView.vue'),
                ),
            },
            {
                path: '/change-password',
                name: 'change-password',
                component: lazyView(
                    () => import('./features/auth/ChangePasswordView.vue'),
                ),
            },
            {
                path: '/privacy',
                name: 'privacy',
                component: lazyView(
                    () => import('./features/auth/PrivacyView.vue'),
                ),
            },
            {
                path: '/install',
                name: 'install',
                component: lazyView(
                    () => import('./features/auth/InstallGuideView.vue'),
                ),
            },
            {
                path: '/',
                name: 'home',
                component: lazyView(
                    () => import('./features/events/HomeView.vue'),
                ),
            },
            {
                path: '/events/:eventId(\\d+)',
                name: 'event',
                component: lazyView(
                    () => import('./features/events/EventDetailView.vue'),
                ),
                props: (route) => ({ eventId: numberParam(route) }),
            },
            {
                path: '/events/:eventId(\\d+)/result/:scope',
                name: 'result',
                component: lazyView(
                    () => import('./features/results/ResultFormView.vue'),
                ),
                props: (route) => ({
                    eventId: numberParam(route),
                    scope: String(route.params['scope']),
                    fix: textQuery(route, 'fix'),
                    edit: textQuery(route, 'edit') !== null,
                    resubmit: textQuery(route, 'resubmit') !== null,
                }),
            },
            {
                path: '/events/:eventId(\\d+)/forfeit',
                name: 'forfeit',
                component: lazyView(
                    () => import('./features/results/ForfeitView.vue'),
                ),
                props: (route) => ({ eventId: numberParam(route) }),
            },
            {
                path: '/queue',
                name: 'outbox',
                component: lazyView(
                    () => import('./features/outbox/OutboxView.vue'),
                ),
            },
            {
                path: '/history',
                name: 'history',
                component: lazyView(
                    () => import('./features/history/HistoryView.vue'),
                ),
            },
            {
                path: '/account',
                name: 'account',
                component: lazyView(
                    () => import('./features/auth/AccountView.vue'),
                ),
            },
            {
                path: '/:pathMatch(.*)*',
                name: 'not-found',
                component: lazyView(
                    () => import('./shared/chrome/NotFoundView.vue'),
                ),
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
