<?php

declare(strict_types=1);

use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;

it('defines the audit action named in the specification catalogue', function (string $name): void {
    expect(AuditAction::tryFrom($name))->toBeInstanceOf(AuditAction::class);
})->with([
    'result.submitted',
    'result.opened',
    'result.claim_expired',
    'result.approved',
    'result.corrected',
    'result.rejected',
    'result.locked',
    'result.reopened',
    'result.reopen_approved',
    'result.reopen_discarded',
    'result.superseded',
    'result.photo_waived',
    'forfeit.reported',
    'forfeit.confirmed',
    'entry.disqualified',
    'judge.locked',
    'judge.unlocked',
    'judge.assignment_removed',
    'judge.scores_entered_by_coa',
    'segment.scores_entered_by_coa',
    'tiebreaker.opened',
    'judge.pin_reset',
    'judge.lockout',
    'auth.login_failed',
    'auth.lockout',
    'auth.denied',
    'account.created',
    'account.deactivated',
    'account.password_reset',
    'account.impersonation_started',
    'account.impersonation_ended',
    'credential.viewed',
    'event.created',
    'event.updated',
    'event.rescheduled',
    'points_table.updated',
    'bracket.generated',
    'bracket.teams_swapped',
    'bracket.league_tie_settled',
    'settings.updated',
    'edition.updated',
    'standings.recomputed',
    'tie.decided',
    'deliberation.started',
    'deliberation.finalized',
    'deduction.recorded',
    'deduction.removed',
    'deduction_report.filed',
    'deduction_report.updated',
    'deduction_report.withdrawn',
    'deduction_report.approved',
    'deduction_report.rejected',
    'deduction_report.reopened',
    'addition.recorded',
    'addition.removed',
    'award.created',
    'award.updated',
    'award.archived',
    'award.deleted',
    'award.winner_assigned',
    'award.winner_removed',
    'release.run',
    'standings.hidden',
    'standings.curtain_updated',
    'standings.curtain_schedule_updated',
    'standings.revealed',
    'slideshow.updated',
    'document.uploaded',
    'document.updated',
    'document.deleted',
    'help_ticket.opened',
    'help_ticket.answered',
    'help_ticket.closed',
]);

it('defines the audit subjects the specification names', function (string $name): void {
    expect(AuditSubject::tryFrom($name))->toBeInstanceOf(AuditSubject::class);
})->with(['result_version', 'event', 'judge', 'setting', 'deliberation', 'deduction', 'deduction_report', 'addition', 'award', 'award_winner', 'standings_curtain', 'curtain_schedule', 'slide', 'document', 'help_ticket']);

it('names every audit action as a unique group and verb in snake case', function (): void {
    $values = array_map(fn (AuditAction $action): string => $action->value, AuditAction::cases());
    $malformed = array_values(array_filter(
        $values,
        fn (string $value): bool => preg_match('/^[a-z]+(_[a-z]+)*\.[a-z]+(_[a-z]+)*$/', $value) !== 1,
    ));

    expect($malformed)->toBe([])
        ->and(array_unique($values))->toHaveCount(count($values));
});

it('names every audit subject in snake case without duplicates', function (): void {
    $values = array_map(fn (AuditSubject $subject): string => $subject->value, AuditSubject::cases());
    $malformed = array_values(array_filter(
        $values,
        fn (string $value): bool => preg_match('/^[a-z]+(_[a-z]+)*$/', $value) !== 1,
    ));

    expect($malformed)->toBe([])
        ->and(array_unique($values))->toHaveCount(count($values));
});
