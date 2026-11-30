<?php

declare(strict_types=1);

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\DeductionReportFactory;
use Database\Factories\DeductionReportPhotoFactory;

it('never deletes a deduction report', function (): void {
    $report = DeductionReportFactory::new()->createOne();

    expect(fn (): ?bool => $report->delete())->toThrow(ImmutableRecordException::class);
});

it('changes a pending report freely and a decided one never', function (DeductionReportStatus $decided): void {
    $report = DeductionReportFactory::new()->createOne();

    $report->update(['note' => 'The team rehearsed in the gym at 10:15 PM, after curfew.', 'status' => $decided]);

    expect($report->refresh()->status)->toBe($decided)
        ->and(fn (): bool => $report->update(['points_tenths' => 10]))->toThrow(ImmutableRecordException::class);
})->with([DeductionReportStatus::Rejected, DeductionReportStatus::Withdrawn]);

it('lets an approved report only return to pending', function (): void {
    $report = DeductionReportFactory::new()->status(DeductionReportStatus::Approved)->createOne();

    expect(fn (): bool => $report->update(['points_tenths' => 10]))->toThrow(ImmutableRecordException::class)
        ->and(fn (): bool => $report->refresh()->update(['status' => DeductionReportStatus::Rejected]))->toThrow(ImmutableRecordException::class);

    $report->refresh()->update(['status' => DeductionReportStatus::Pending, 'reviewed_by' => null, 'reviewed_at' => null, 'review_reason' => 'Approved by mistake.']);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
});

it('never changes a stored evidence photo', function (): void {
    $photo = DeductionReportPhotoFactory::new()->createOne();

    expect(fn (): bool => $photo->update(['mime' => 'image/webp']))->toThrow(ImmutableRecordException::class);
});
