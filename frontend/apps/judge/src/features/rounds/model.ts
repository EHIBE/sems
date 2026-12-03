import {
    toManilaIso,
    type JudgeAssignments,
    type JudgeMyScores,
    type JudgeRound,
} from '@sems/api-client';
import { cellKey } from '../scoring/cells';
import {
    criterionScale,
    exactThousandths,
    scaleOf,
    type Scale,
} from '../scoring/scale';
import { weightHundredthsOf } from '../scoring/weighted';

export interface EntryModel {
    readonly id: number;
    readonly code: string;
    readonly name: string;
    readonly order: number;
}

export interface CriterionModel {
    readonly id: number;
    readonly name: string;
    readonly weightHundredths: number;
    readonly scale: Scale;
    readonly isScoredOutOfWeight: boolean;
}

export interface RoundModel {
    readonly id: number;
    readonly name: string;
    readonly entries: readonly EntryModel[];
    readonly criteria: readonly CriterionModel[];
    readonly scale: Scale;
    readonly locked: boolean;
    readonly lockedAt: string | null;
}

export interface RoundSummary {
    readonly id: number;
    readonly name: string;
    readonly sequence: number;
    readonly locked: boolean;
}

export interface AssignmentsModel {
    readonly assignmentId: number;
    readonly event: { readonly id: number; readonly name: string };
    readonly rounds: readonly RoundSummary[];
}

export interface ServerScores {
    readonly revision: number;
    readonly locked: boolean;
    readonly values: Readonly<Record<string, number>>;
}

export class UnusableRoundError extends Error {
    constructor(message: string) {
        super(message);
        this.name = 'UnusableRoundError';
    }
}

export function toRoundModel(round: JudgeRound): RoundModel {
    const scale = scaleOf(round.scale);

    if (scale === null) {
        throw new UnusableRoundError(
            'The scoring scale of this round is not usable.',
        );
    }

    const criteria: CriterionModel[] = round.criteria.map((criterion) => {
        const weightHundredths = weightHundredthsOf(criterion.weight);
        const ownScale = criterionScale(scale, criterion.maximum);

        if (weightHundredths === null || ownScale === null) {
            throw new UnusableRoundError(
                'A criterion weight of this round is not usable.',
            );
        }

        return {
            id: criterion.id,
            name: criterion.name,
            weightHundredths,
            scale: ownScale,
            isScoredOutOfWeight: criterion.maximum !== undefined,
        };
    });

    return {
        id: round.id,
        name: round.name,
        entries: round.entries
            .map((entry) => ({
                id: entry.id,
                code: entry.team_code,
                name: entry.team_name,
                order: entry.order,
            }))
            .sort(
                (left, right) => left.order - right.order || left.id - right.id,
            ),
        criteria,
        scale,
        locked: round.lock.locked,
        lockedAt:
            round.lock.locked_at === null
                ? null
                : toManilaIso(round.lock.locked_at),
    };
}

export function toAssignmentsModel(
    assignments: JudgeAssignments,
): AssignmentsModel {
    return {
        assignmentId: assignments.assignment_id,
        event: { id: assignments.event.id, name: assignments.event.name },
        rounds: assignments.rounds
            .map((round) => ({
                id: round.id,
                name: round.name,
                sequence: round.sequence,
                locked: round.locked,
            }))
            .sort(
                (left, right) =>
                    left.sequence - right.sequence || left.id - right.id,
            ),
    };
}

export function toServerScores(scores: JudgeMyScores): ServerScores {
    const values: Record<string, number> = {};

    for (const score of scores.scores) {
        const thousandths = exactThousandths(score.value);

        if (thousandths === null) {
            throw new UnusableRoundError(
                'A saved score is not a usable number.',
            );
        }

        values[cellKey(score.event_entry_id, score.criterion_id)] = thousandths;
    }

    return { revision: scores.revision, locked: scores.locked, values };
}
