import { computed, ref, type ComputedRef } from 'vue';

export interface InstallPromptEvent extends Event {
    prompt(): Promise<void>;
    readonly userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

export interface InstallTarget {
    addEventListener(type: string, listener: (event: Event) => void): void;
}

const DISMISS_KEY = 'trackbase-judge-install-dismissed';

const deferred = ref<InstallPromptEvent | null>(null);
const dismissed = ref(readDismissed());

function readDismissed(): boolean {
    try {
        return globalThis.localStorage?.getItem(DISMISS_KEY) === '1';
    } catch {
        return false;
    }
}

function isInstallPromptEvent(event: Event): event is InstallPromptEvent {
    return 'prompt' in event && typeof event.prompt === 'function';
}

export function captureInstallPrompt(target: InstallTarget): void {
    target.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();

        if (isInstallPromptEvent(event)) {
            deferred.value = event;
        }
    });
    target.addEventListener('appinstalled', () => {
        deferred.value = null;
    });
}

export function resetInstallPrompt(): void {
    deferred.value = null;
    dismissed.value = false;
}

export function useInstallPrompt(): {
    canInstall: ComputedRef<boolean>;
    install: () => Promise<void>;
    dismiss: () => void;
} {
    const canInstall = computed(
        () => deferred.value !== null && !dismissed.value,
    );

    async function install(): Promise<void> {
        const event = deferred.value;

        if (event === null) {
            return;
        }

        deferred.value = null;
        await event.prompt();
    }

    function dismiss(): void {
        dismissed.value = true;

        try {
            globalThis.localStorage?.setItem(DISMISS_KEY, '1');
        } catch {
            return;
        }
    }

    return { canInstall, install, dismiss };
}
