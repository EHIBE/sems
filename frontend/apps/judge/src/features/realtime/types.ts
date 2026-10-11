export type LinkState =
    | 'connected'
    | 'connecting'
    | 'disconnected'
    | 'unavailable';

export interface RealtimeHandlers {
    onMessage(): void;
    onReconnect(): void;
    onState(state: LinkState): void;
}

export interface RealtimeLink {
    stop(): void;
}

export type RealtimeConnector = (
    assignmentId: number,
    handlers: RealtimeHandlers,
) => RealtimeLink;

export const NO_LINK: RealtimeLink = {
    stop: () => undefined,
};
