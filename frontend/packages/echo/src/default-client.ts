import Echo from 'laravel-echo';
import type { EchoConfig } from './config';
import type { RealtimeClient } from './types';

export function adaptEcho(echo: Echo<'reverb'>): RealtimeClient {
    return {
        privateChannel: (name) => echo.private(name),
        leave: (name) => {
            echo.leave(name);
        },
        leaveAllChannels: () => {
            echo.leaveAllChannels();
        },
        connectionStatus: () => echo.connectionStatus(),
        onConnectionChange: (callback) =>
            echo.connector.onConnectionChange(callback),
        socketId: () => echo.socketId(),
        disconnect: () => {
            echo.disconnect();
        },
    };
}

export function createDefaultClient(config: EchoConfig): RealtimeClient {
    return adaptEcho(new Echo(config));
}
