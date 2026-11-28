import { z } from 'zod';
import { parseApiTimestamp } from '../time';

export const idSchema = z.number().int().positive();

export const countSchema = z.number().int().min(0);

export const apiTimestampSchema = z.string().transform((value, ctx) => {
    const parsed = parseApiTimestamp(value);

    if (parsed === null) {
        ctx.issues.push({
            code: 'custom',
            message: 'Expected an ISO 8601 timestamp with an offset',
            input: value,
        });

        return z.NEVER;
    }

    return parsed;
});

export const nullableTimestampSchema = apiTimestampSchema.nullable();

const DECIMAL = /^-?\d+(?:\.\d+)?$/;

export const decimalSchema = z
    .union([z.number().finite(), z.string().regex(DECIMAL)])
    .transform((value) => (typeof value === 'number' ? value : Number(value)));

export const entryStatusSchema = z.enum([
    'competing',
    'forfeit',
    'disqualified',
    'no_show',
]);

export const versionStateSchema = z.enum([
    'draft',
    'submitted',
    'under_review',
    'rejected',
    'approved',
    'locked',
    'reopened',
    'superseded',
    'discarded',
]);

export const attachmentKindSchema = z.enum([
    'score_sheet',
    'late_evidence',
    'forfeit_photo',
]);

export const forfeitReportStatusSchema = z.enum([
    'reported',
    'confirmed',
    'dismissed',
]);

export const roundKindSchema = z.enum(['informational', 'judged']);

export const roundFormatSchema = z.enum(['match', 'ranked']);

export const volunteerBucketSchema = z.enum(['today', 'upcoming', 'finished']);

export const roleSchema = z.enum([
    'admin',
    'organizer',
    'tabulator',
    'publication',
    'volunteer',
]);

export const actorKindSchema = z.enum(['user', 'judge', 'system']);

export type EntryStatus = z.output<typeof entryStatusSchema>;
export type VersionState = z.output<typeof versionStateSchema>;
export type AttachmentKind = z.output<typeof attachmentKindSchema>;
export type ForfeitReportStatus = z.output<typeof forfeitReportStatusSchema>;
export type RoundKind = z.output<typeof roundKindSchema>;
export type RoundFormat = z.output<typeof roundFormatSchema>;
export type VolunteerBucket = z.output<typeof volunteerBucketSchema>;
export type Role = z.output<typeof roleSchema>;
export type ActorKind = z.output<typeof actorKindSchema>;
