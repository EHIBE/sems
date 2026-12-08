import { createInertiaApp } from '@inertiajs/vue3';

const appName =
    import.meta.env.VITE_APP_NAME || 'Scoring and Event Monitoring System';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#0B1F26',
    },
});
