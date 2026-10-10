export const BACKOFF_SECONDS: readonly number[] = [2, 5, 15, 30, 60];

export const MAX_RETRY_AFTER_SECONDS = 900;

export type Jitter = (baseSeconds: number) => number;

export const noJitter: Jitter = (baseSeconds) => baseSeconds;

export function randomJitter(random: () => number = Math.random): Jitter {
    return (baseSeconds) => baseSeconds * (0.8 + 0.4 * random());
}

export function backoffSeconds(
    attempts: number,
    schedule: readonly number[] = BACKOFF_SECONDS,
): number {
    const last = schedule.at(-1);

    if (last === undefined) {
        return 0;
    }

    const index = Math.max(0, Math.floor(attempts) - 1);

    return schedule[index] ?? last;
}

export function retryDelayMs(
    attempts: number,
    retryAfterSeconds: number | undefined,
    jitter: Jitter,
    schedule: readonly number[] = BACKOFF_SECONDS,
): number {
    const requested =
        retryAfterSeconds !== undefined &&
        Number.isFinite(retryAfterSeconds) &&
        retryAfterSeconds > 0
            ? Math.min(retryAfterSeconds, MAX_RETRY_AFTER_SECONDS)
            : 0;
    const seconds = Math.max(
        jitter(backoffSeconds(attempts, schedule)),
        requested,
    );

    return Math.max(0, Math.round(seconds * 1000));
}
