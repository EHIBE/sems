import { defineStore } from 'pinia';
import { ref } from 'vue';
import { describeFailure } from '../../shared/problems';
import { useServices } from '../../shared/services';

export const usePrivacyStore = defineStore('privacy', () => {
    const services = useServices();
    const status = ref<'idle' | 'loading' | 'ready' | 'error'>('idle');
    const text = ref('');
    const fromCache = ref(false);
    const message = ref<string | null>(null);

    async function load(): Promise<void> {
        status.value = 'loading';

        try {
            const notice = await services.privacy.load();

            text.value = notice.text;
            fromCache.value = notice.source === 'cache';
            message.value = null;
            status.value = 'ready';
        } catch (error) {
            message.value = describeFailure(error).message;
            status.value = 'error';
        }
    }

    return { status, text, fromCache, message, load };
});
