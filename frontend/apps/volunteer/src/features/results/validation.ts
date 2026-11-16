import { tabulator } from '../../shared/branding';
import { PHOTO_MAX_PER_PARENT } from '@sems/offline-queue';
import { MAX_REMARKS_LENGTH } from '../../shared/config';
import type { ResultDraft } from './draft';
import {
    competingEntries,
    rankingViolations,
    type RankingPolicy,
} from './ranking';

export const CLIENT_RANKING_POLICY: RankingPolicy = 'keep_rank';

export const MAX_RAW_SCORE_VALUE = 99999.999;

const RAW_SCORE_PATTERN = /^\d{1,5}(?:\.\d{1,3})?$/;

export interface EntryErrors {
    status?: string;
    rank?: string;
    rawScore?: string;
}

export interface DraftErrors {
    form: string[];
    entries: Record<number, EntryErrors>;
    remarks: string | null;
    photos: string | null;
}

export interface DraftValidation {
    ok: boolean;
    errors: DraftErrors;
    warnings: string[];
}

export interface ValidationOptions {
    policy?: RankingPolicy;
    existingPhotos?: number;
}

export function parseRawScore(
    text: string,
): { ok: true; value: number | null } | { ok: false } {
    const trimmed = text.trim();

    if (trimmed === '') {
        return { ok: true, value: null };
    }

    if (!RAW_SCORE_PATTERN.test(trimmed)) {
        return { ok: false };
    }

    const value = Number(trimmed);

    return value <= MAX_RAW_SCORE_VALUE ? { ok: true, value } : { ok: false };
}

function codePointLength(text: string): number {
    return Array.from(text).length;
}

export function validateDraft(
    draft: ResultDraft,
    options: ValidationOptions = {},
): DraftValidation {
    const errors: DraftErrors = {
        form: [],
        entries: {},
        remarks: null,
        photos: null,
    };
    const warnings: string[] = [];
    const policy = options.policy ?? CLIENT_RANKING_POLICY;
    const photoCount = draft.photos.length + (options.existingPhotos ?? 0);

    function entryError(entryId: number): EntryErrors {
        const existing = errors.entries[entryId];

        if (existing !== undefined) {
            return existing;
        }

        const created: EntryErrors = {};
        errors.entries[entryId] = created;

        return created;
    }

    if (draft.entries.length === 0) {
        errors.form.push('This event has no entries to rank.');
    }

    for (const entry of draft.entries) {
        if (entry.status === 'competing' && entry.rank === null) {
            entryError(entry.entryId).rank = 'Pick a rank for this entry.';
        }

        if (entry.status !== 'competing' && entry.rank !== null) {
            entryError(entry.entryId).rank =
                'An entry that did not compete has no rank.';
        }

        if (!parseRawScore(entry.rawScore).ok) {
            entryError(entry.entryId).rawScore =
                'Use a number from 0 to 99999.999 with up to 3 decimals.';
        }
    }

    for (const entryId of rankingViolations(draft.entries, policy)) {
        const entry = entryError(entryId);

        entry.rank ??=
            'These ranks leave a gap. Tied entries share a rank and the next rank is skipped (1, 2, 2, 4).';
    }

    if (codePointLength(draft.remarks) > MAX_REMARKS_LENGTH) {
        errors.remarks = `Remarks can have at most ${MAX_REMARKS_LENGTH} characters.`;
    }

    if (photoCount > PHOTO_MAX_PER_PARENT) {
        errors.photos = `You can attach at most ${PHOTO_MAX_PER_PARENT} photos.`;
    }

    if (photoCount === 0) {
        warnings.push(
            `No photo of the score sheet is attached. ${tabulator()} may ask you for one.`,
        );
    }

    if (
        draft.entries.length > 0 &&
        competingEntries(draft.entries).length === 0
    ) {
        warnings.push('No entry is marked as competing.');
    }

    const ok =
        errors.form.length === 0 &&
        Object.keys(errors.entries).length === 0 &&
        errors.remarks === null &&
        errors.photos === null;

    return { ok, errors, warnings };
}
