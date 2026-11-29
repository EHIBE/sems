<?php

declare(strict_types=1);

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\AwardWinnerFactory;

it('never deletes an award winner one by one', function (): void {
    $winner = AwardWinnerFactory::new()->createOne();

    expect(fn (): ?bool => $winner->delete())->toThrow(ImmutableRecordException::class);
});

it('changes an award winner only by removing it once', function (): void {
    $winner = AwardWinnerFactory::new()->createOne();

    expect(fn (): bool => $winner->update(['winner_names' => ['Someone Else']]))->toThrow(ImmutableRecordException::class);

    $winner->refresh()->update(['removed_at' => '2026-12-14 02:00:00', 'removed_by' => $winner->recorded_by, 'removal_reason' => 'Assigned to the wrong debater.', 'active_key' => null]);

    expect($winner->isActive())->toBeFalse()
        ->and(fn (): bool => $winner->update(['removal_reason' => 'A different story told later.']))->toThrow(ImmutableRecordException::class);
});

it('keys an active factory winner by its award so an award has one winner', function (): void {
    $winner = AwardWinnerFactory::new()->createOne();

    expect($winner->active_key)->toBe($winner->award_id);
});
