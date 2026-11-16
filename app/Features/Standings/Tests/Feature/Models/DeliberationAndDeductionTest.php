<?php

declare(strict_types=1);

use App\Features\Standings\Enums\DeliberationStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\DeductionFactory;
use Database\Factories\DeliberationFactory;

it('never deletes a deliberation or a deduction one by one', function (): void {
    $deduction = DeductionFactory::new()->createOne();

    expect(fn (): ?bool => $deduction->delete())->toThrow(ImmutableRecordException::class)
        ->and(fn (): ?bool => DeliberationFactory::new()->createOne()->delete())->toThrow(ImmutableRecordException::class);
});

it('lets an open deliberation move to finalized and then freezes it', function (): void {
    $deliberation = DeliberationFactory::new()->createOne();

    $deliberation->update(['status' => DeliberationStatus::Finalized, 'finalize_note' => 'Agreed by every COA officer present.']);

    expect(fn (): bool => $deliberation->update(['status' => DeliberationStatus::InDeliberation]))->toThrow(ImmutableRecordException::class);
});

it('changes a deduction only by removing it once', function (): void {
    $deduction = DeductionFactory::new()->createOne();

    expect(fn (): bool => $deduction->update(['points_tenths' => 10]))->toThrow(ImmutableRecordException::class);

    $deduction->refresh()->update(['removed_at' => '2026-03-28 02:00:00', 'removed_by' => $deduction->recorded_by, 'removal_reason' => 'Recorded twice by mistake.']);

    expect($deduction->isActive())->toBeFalse()
        ->and(fn (): bool => $deduction->update(['removal_reason' => 'A different story told later.']))->toThrow(ImmutableRecordException::class);
});
