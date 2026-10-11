import type { RealtimeConnector, RealtimeHandlers } from './link';

export type ConnectorLoader = () => Promise<RealtimeConnector>;

export function createLazyConnector(load: ConnectorLoader): RealtimeConnector {
    return (userId: number, handlers: RealtimeHandlers) => {
        let stopped = false;
        let stopLink: (() => void) | null = null;

        load().then(
            (connector) => {
                if (stopped) {
                    return;
                }

                const link = connector(userId, handlers);

                stopLink = () => {
                    link.stop();
                };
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
                stopLink?.();
                stopLink = null;
            },
        };
    };
}
