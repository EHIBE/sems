import type { RealtimeConnector, RealtimeLink } from './types';

export function createLazyConnector(
    load: () => Promise<RealtimeConnector>,
): RealtimeConnector {
    return (assignmentId, handlers) => {
        let stopped = false;
        let inner: RealtimeLink | null = null;

        load().then(
            (connector) => {
                if (!stopped) {
                    inner = connector(assignmentId, handlers);
                }
            },
            () => {
                if (!stopped) {
                    handlers.onState('unavailable');
                }
            },
        );

        return {
            stop() {
                stopped = true;
                inner?.stop();
                inner = null;
            },
        };
    };
}
