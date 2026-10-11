type Callback = (data: unknown) => void;
type GlobalCallback = (event: string, data: unknown) => void;

export class FakePusherSubscription {
    private readonly bound = new Map<string, Callback[]>();
    private globals: GlobalCallback[] = [];

    bind(event: string, callback: Callback): this {
        this.bound.set(event, [...(this.bound.get(event) ?? []), callback]);

        return this;
    }

    unbind(event: string, callback?: Callback): this {
        if (callback === undefined) {
            this.bound.delete(event);

            return this;
        }

        this.bound.set(
            event,
            (this.bound.get(event) ?? []).filter(
                (candidate) => candidate !== callback,
            ),
        );

        return this;
    }

    bind_global(callback: GlobalCallback): this {
        this.globals.push(callback);

        return this;
    }

    unbind_global(callback?: GlobalCallback): this {
        this.globals =
            callback === undefined
                ? []
                : this.globals.filter((candidate) => candidate !== callback);

        return this;
    }

    deliver(event: string, data: unknown): void {
        for (const callback of this.bound.get(event) ?? []) {
            callback(data);
        }

        for (const callback of this.globals) {
            callback(event, data);
        }
    }
}

export class FakePusherConnection {
    state = 'initialized';
    socket_id = 'fake-socket';

    private readonly bound = new Map<string, (() => void)[]>();

    bind(event: string, callback: () => void): void {
        this.bound.set(event, [...(this.bound.get(event) ?? []), callback]);
    }

    unbind(event: string, callback: () => void): void {
        this.bound.set(
            event,
            (this.bound.get(event) ?? []).filter(
                (candidate) => candidate !== callback,
            ),
        );
    }

    transitionTo(state: string): void {
        this.state = state;

        for (const callback of this.bound.get('state_change') ?? []) {
            callback();
        }
    }

    boundCount(): number {
        return [...this.bound.values()].reduce(
            (total, list) => total + list.length,
            0,
        );
    }
}

export class FakePusher {
    readonly connection = new FakePusherConnection();
    readonly subscriptions = new Map<string, FakePusherSubscription>();
    readonly subscribeCalls: string[] = [];
    readonly unsubscribeCalls: string[] = [];
    disconnectCalls = 0;

    subscribe(name: string): FakePusherSubscription {
        this.subscribeCalls.push(name);

        const subscription = new FakePusherSubscription();
        this.subscriptions.set(name, subscription);

        return subscription;
    }

    unsubscribe(name: string): void {
        this.unsubscribeCalls.push(name);
        this.subscriptions.delete(name);
    }

    disconnect(): void {
        this.disconnectCalls += 1;
        this.connection.transitionTo('disconnected');
    }

    emit(channel: string, event: string, data: unknown): void {
        this.subscription(channel).deliver(event, data);
    }

    succeed(channel: string): void {
        this.subscription(channel).deliver('pusher:subscription_succeeded', {});
    }

    reject(channel: string, error: unknown): void {
        this.subscription(channel).deliver('pusher:subscription_error', error);
    }

    private subscription(channel: string): FakePusherSubscription {
        const subscription = this.subscriptions.get(channel);

        if (subscription === undefined) {
            throw new Error(`Not subscribed to ${channel}.`);
        }

        return subscription;
    }
}
