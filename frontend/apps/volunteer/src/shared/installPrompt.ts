import { computed, ref, type ComputedRef } from 'vue';

export const INSTALL_DISMISSED_KEY = 'trackbase-volunteer-install-dismissed';

interface InstallEvent extends Event {
    prompt(): Promise<void>;
}

export interface InstallStore {
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
}

export interface InstallPrompt {
    canInstall: ComputedRef<boolean>;
    listen(): void;
    install(): Promise<void>;
    dismiss(): void;
}

function isInstallEvent(event: Event): event is InstallEvent {
    return (
        'prompt' in event &&
        typeof (event as { prompt: unknown }).prompt === 'function'
    );
}

function readDismissed(store: InstallStore | null): boolean {
    if (store === null) {
        return false;
    }

    try {
        return store.getItem(INSTALL_DISMISSED_KEY) === '1';
    } catch {
        return false;
    }
}

function writeDismissed(store: InstallStore | null): void {
    if (store === null) {
        return;
    }

    try {
        store.setItem(INSTALL_DISMISSED_KEY, '1');
    } catch {
        return;
    }
}

export function createInstallPrompt(
    target: EventTarget,
    store: InstallStore | null,
): InstallPrompt {
    const available = ref<InstallEvent | null>(null);
    const dismissed = ref(readDismissed(store));
    let listening = false;

    const canInstall = computed(
        () => available.value !== null && !dismissed.value,
    );

    function listen(): void {
        if (listening) {
            return;
        }

        listening = true;
        target.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();

            if (isInstallEvent(event)) {
                available.value = event;
            }
        });
        target.addEventListener('appinstalled', () => {
            available.value = null;
        });
    }

    async function install(): Promise<void> {
        const event = available.value;

        if (event === null) {
            return;
        }

        available.value = null;

        try {
            await event.prompt();
        } catch {
            return;
        }
    }

    function dismiss(): void {
        dismissed.value = true;
        writeDismissed(store);
    }

    return { canInstall, listen, install, dismiss };
}

let shared: InstallPrompt | null = null;

function browserStore(): InstallStore | null {
    try {
        return globalThis.localStorage;
    } catch {
        return null;
    }
}

export function useInstallPrompt(): InstallPrompt {
    shared ??= createInstallPrompt(globalThis, browserStore());

    return shared;
}
