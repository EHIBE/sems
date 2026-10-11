import { onBeforeUnmount, shallowRef, type ShallowRef } from 'vue';
import { useRouter } from 'vue-router';

export interface RouteFailure {
    failedPath: Readonly<ShallowRef<string | null>>;
    retry: () => Promise<void>;
}

export function useRouteFailure(): RouteFailure {
    const router = useRouter();
    const failedPath = shallowRef<string | null>(null);

    const stopError = router.onError((_error, to) => {
        failedPath.value = to.fullPath;
    });
    const stopAfter = router.afterEach((_to, _from, failure) => {
        if (failure === undefined) {
            failedPath.value = null;
        }
    });

    async function retry(): Promise<void> {
        const target = failedPath.value;

        if (target === null) {
            return;
        }

        failedPath.value = null;
        await router.push(target);
    }

    onBeforeUnmount(() => {
        stopError();
        stopAfter();
    });

    return { failedPath, retry };
}
