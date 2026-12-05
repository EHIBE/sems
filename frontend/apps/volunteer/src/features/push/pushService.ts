import type { PushSubscribePayload } from '@sems/api-client';
import type { ApiGateway } from '../../api/gateway';
import { urlBase64ToBytes } from './pushLogic';

export type PushStatus =
    | 'unsupported'
    | 'unavailable'
    | 'blocked'
    | 'off'
    | 'on';

export interface PushDevice {
    readonly endpoint: string;
    toPayload(): PushSubscribePayload | null;
    unsubscribe(): Promise<boolean>;
}

export interface PushBrowser {
    isSupported(): boolean;
    permission(): 'default' | 'granted' | 'denied';
    requestPermission(): Promise<'default' | 'granted' | 'denied'>;
    current(): Promise<PushDevice | null>;
    subscribe(
        applicationServerKey: Uint8Array<ArrayBuffer>,
    ): Promise<PushDevice>;
}

export type PushApi = Pick<
    ApiGateway['volunteer'],
    'pushKey' | 'subscribePush' | 'unsubscribePush'
>;

export interface PushService {
    status(): Promise<PushStatus>;
    enable(): Promise<PushStatus>;
    disable(): Promise<PushStatus>;
}

export function createPushService(
    api: PushApi,
    browser: PushBrowser,
): PushService {
    async function status(): Promise<PushStatus> {
        if (!browser.isSupported()) {
            return 'unsupported';
        }

        if (browser.permission() === 'denied') {
            return 'blocked';
        }

        return (await browser.current()) === null ? 'off' : 'on';
    }

    async function enable(): Promise<PushStatus> {
        if (!browser.isSupported()) {
            return 'unsupported';
        }

        if ((await browser.requestPermission()) !== 'granted') {
            return status();
        }

        const { public_key: key } = await api.pushKey();

        if (key === null) {
            return 'unavailable';
        }

        const device =
            (await browser.current()) ??
            (await browser.subscribe(urlBase64ToBytes(key)));
        const payload = device.toPayload();

        if (payload === null) {
            await device.unsubscribe();

            return 'off';
        }

        await api.subscribePush(payload);

        return 'on';
    }

    async function disable(): Promise<PushStatus> {
        const device = browser.isSupported() ? await browser.current() : null;

        if (device === null) {
            return status();
        }

        try {
            await api.unsubscribePush(device.endpoint);
        } finally {
            await device.unsubscribe();
        }

        return 'off';
    }

    return { status, enable, disable };
}
