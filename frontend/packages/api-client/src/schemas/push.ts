import { z } from 'zod';
import { idSchema } from './common';

export const pushKeySchema = z.object({
    public_key: z.string().min(1).nullable(),
});

export const pushSubscriptionSchema = z.object({ id: idSchema });

export const pushSubscribePayloadSchema = z.object({
    endpoint: z.string().startsWith('https://'),
    keys: z.object({
        p256dh: z.string().min(1),
        auth: z.string().min(1),
    }),
});

export const pushUnsubscribePayloadSchema = z.object({
    endpoint: z.string().min(1),
});

export type PushKey = z.infer<typeof pushKeySchema>;
export type PushSubscriptionRecord = z.infer<typeof pushSubscriptionSchema>;
export type PushSubscribePayload = z.infer<typeof pushSubscribePayloadSchema>;
