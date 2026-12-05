import type { PushBrowser, PushDevice } from './pushService';

function device(subscription: PushSubscription): PushDevice {
    return {
        endpoint: subscription.endpoint,
        toPayload() {
            const json = subscription.toJSON();
            const p256dh = json.keys?.p256dh;
            const auth = json.keys?.auth;

            if (
                json.endpoint === undefined ||
                p256dh === undefined ||
                auth === undefined
            ) {
                return null;
            }

            return { endpoint: json.endpoint, keys: { p256dh, auth } };
        },
        unsubscribe: () => subscription.unsubscribe(),
    };
}

async function registration(): Promise<ServiceWorkerRegistration> {
    return navigator.serviceWorker.ready;
}

export function browserPush(): PushBrowser {
    return {
        isSupported: () =>
            'serviceWorker' in navigator &&
            'PushManager' in globalThis &&
            'Notification' in globalThis,
        permission: () => Notification.permission,
        requestPermission: () => Notification.requestPermission(),
        async current() {
            const existing = await (
                await registration()
            ).pushManager.getSubscription();

            return existing === null ? null : device(existing);
        },
        async subscribe(applicationServerKey) {
            return device(
                await (
                    await registration()
                ).pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey,
                }),
            );
        },
    };
}
