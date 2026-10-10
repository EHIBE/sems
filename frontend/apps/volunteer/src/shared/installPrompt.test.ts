import { describe, expect, it } from 'vite-plus/test';
import {
    createInstallPrompt,
    INSTALL_DISMISSED_KEY,
    type InstallStore,
} from './installPrompt';

class MemoryStore implements InstallStore {
    readonly values = new Map<string, string>();

    getItem(key: string): string | null {
        return this.values.get(key) ?? null;
    }

    setItem(key: string, value: string): void {
        this.values.set(key, value);
    }
}

function offer(target: EventTarget): { prompted: () => number } {
    let count = 0;
    const event = new Event('beforeinstallprompt', { cancelable: true });

    Object.assign(event, {
        prompt: async () => {
            count += 1;
        },
    });
    target.dispatchEvent(event);

    return { prompted: () => count };
}

describe('install prompt', () => {
    it('cannot install until the browser offers it', () => {
        const prompt = createInstallPrompt(new EventTarget(), null);

        prompt.listen();

        expect(prompt.canInstall.value).toBe(false);
    });

    it('can install once the browser offers it, and asks the browser when told to', async () => {
        const target = new EventTarget();
        const prompt = createInstallPrompt(target, null);

        prompt.listen();

        const offered = offer(target);

        expect(prompt.canInstall.value).toBe(true);

        await prompt.install();

        expect(offered.prompted()).toBe(1);
        expect(prompt.canInstall.value).toBe(false);
    });

    it('stays hidden after the person says not now', () => {
        const target = new EventTarget();
        const store = new MemoryStore();
        const prompt = createInstallPrompt(target, store);

        prompt.listen();
        offer(target);
        prompt.dismiss();

        expect(prompt.canInstall.value).toBe(false);
        expect(store.getItem(INSTALL_DISMISSED_KEY)).toBe('1');

        const again = createInstallPrompt(target, store);

        again.listen();
        offer(target);

        expect(again.canInstall.value).toBe(false);
    });

    it('forgets the offer once the app is installed', () => {
        const target = new EventTarget();
        const prompt = createInstallPrompt(target, null);

        prompt.listen();
        offer(target);
        target.dispatchEvent(new Event('appinstalled'));

        expect(prompt.canInstall.value).toBe(false);
    });

    it('works when storage is blocked', () => {
        const blocked: InstallStore = {
            getItem: () => {
                throw new Error('blocked');
            },
            setItem: () => {
                throw new Error('blocked');
            },
        };
        const target = new EventTarget();
        const prompt = createInstallPrompt(target, blocked);

        prompt.listen();
        offer(target);
        prompt.dismiss();

        expect(prompt.canInstall.value).toBe(false);
    });
});
