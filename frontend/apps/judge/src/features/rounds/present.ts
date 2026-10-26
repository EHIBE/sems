import { plural } from '../../shared/format';
import type { LockFlow } from './lockFlow';
import type { RoundSummary } from './model';
import type { EntryProgress } from './progress';
import {
    formatMaximum,
    formatTotal,
    weightsAddUp,
    type WeightedTotal,
} from '../scoring/weighted';

export function formatWeight(hundredths: number): string {
    const whole = Math.floor(hundredths / 100);
    const fraction = String(hundredths % 100)
        .padStart(2, '0')
        .replace(/0+$/, '');

    return fraction === '' ? String(whole) : `${whole}.${fraction}`;
}

export function entryStateLabel(progress: EntryProgress): string {
    if (progress.complete) {
        return `Scored ${formatTotal(progress.total)} / ${formatMaximum(progress.total)}`;
    }

    if (progress.scored === 0) {
        return 'Not started';
    }

    return `${progress.scored} of ${progress.of} scored`;
}

export function weightsNotice(total: WeightedTotal): string | null {
    return weightsAddUp(total)
        ? null
        : `These criteria weights add up to ${formatWeight(total.weightHundredths)}%, not 100%. Tell the event staff.`;
}

export function roundLabel(round: RoundSummary): string {
    return `Round ${round.sequence}`;
}

export function missingLabel(missing: number): string {
    return plural(missing, 'score is', 'scores are') + ' still missing';
}

export function soleRoundTarget(
    list: boolean,
    rounds: readonly RoundSummary[],
): number | null {
    if (list) {
        return null;
    }

    const [only, ...rest] = rounds;

    return only !== undefined && rest.length === 0 ? only.id : null;
}

export function flowHeading(flow: LockFlow): string {
    switch (flow.state) {
        case 'locked':
            return 'My locked scores';
        case 'locking':
            return 'Locking your scores';
        default:
            return 'Review and lock';
    }
}
