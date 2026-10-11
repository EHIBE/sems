import { z } from 'zod';
import {
    actorKindSchema,
    apiTimestampSchema,
    idSchema,
    roleSchema,
} from './common';
import { blind } from './judge';

export const departmentSchema = z.object({
    id: idSchema,
    code: z.string(),
    name: z.string(),
    team_name: z.string(),
});

const profileCoreShape = {
    kind: actorKindSchema,
    id: idSchema.nullable(),
    name: z.string(),
    username: z.string().nullable(),
    role: roleSchema.nullable(),
    department: departmentSchema.nullable(),
    must_change_password: z.boolean(),
};

export const profileCoreSchema = z.object(profileCoreShape);

export const profileSchema = z.object({
    ...profileCoreShape,
    abilities: z.array(z.string()),
});

export const volunteerLoginResponseSchema = z.object({
    token: z.string().min(1),
    expires_at: apiTimestampSchema,
    abilities: z.array(z.string()),
    user: profileCoreSchema,
});

export const judgeIdentitySchema = z.object({
    handle: z.string(),
    name: z.string(),
    assignment_id: idSchema,
});

export const JUDGE_LOGIN_ALLOWED_PATHS = [
    'judge',
    'judge.handle',
    'judge.assignment_id',
] as const;

export const judgeLoginResponseSchema = z.object({
    token: z.string().min(1),
    expires_at: apiTimestampSchema,
    abilities: z.array(z.string()),
    judge: judgeIdentitySchema,
});

export const guardedJudgeLoginResponseSchema = blind(
    judgeLoginResponseSchema,
    JUDGE_LOGIN_ALLOWED_PATHS,
);

export const privacyNoticeSchema = z.object({
    notice: z.string(),
});

export const healthStatusSchema = z.enum(['ok', 'degraded']);

export const healthSchema = z.object({
    status: healthStatusSchema,
});

export type Department = z.output<typeof departmentSchema>;
export type Profile = z.output<typeof profileSchema>;
export type ProfileCore = z.output<typeof profileCoreSchema>;
export type VolunteerLoginResponse = z.output<
    typeof volunteerLoginResponseSchema
>;
export type JudgeIdentity = z.output<typeof judgeIdentitySchema>;
export type JudgeLoginResponse = z.output<typeof judgeLoginResponseSchema>;
export type PrivacyNotice = z.output<typeof privacyNoticeSchema>;
export type HealthStatus = z.output<typeof healthStatusSchema>;
export type Health = z.output<typeof healthSchema>;
