<?php

declare(strict_types=1);

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\AdditionFactory;

it('never deletes an addition one by one', function (): void {
    $addition = AdditionFactory::new()->createOne();

    expect(fn (): ?bool => $addition->delete())->toThrow(ImmutableRecordException::class);
});

it('changes an addition only by removing it once', function (): void {
    $addition = AdditionFactory::new()->createOne();

    expect(fn (): bool => $addition->update(['points_tenths' => 10]))->toThrow(ImmutableRecordException::class)
        ->and(fn (): bool => $addition->refresh()->update(['title' => 'Best Speaker']))->toThrow(ImmutableRecordException::class);

    $addition->refresh()->update(['removed_at' => '2026-12-14 02:00:00', 'removed_by' => $addition->recorded_by, 'removal_reason' => 'Recorded twice by mistake.', 'active_key' => null]);

    expect($addition->isActive())->toBeFalse()
        ->and(fn (): bool => $addition->update(['removal_reason' => 'A different story told later.']))->toThrow(ImmutableRecordException::class);
});

it('gives an active factory row its duplicate key', function (): void {
    $addition = AdditionFactory::new()->createOne(['title' => ' War on Waste ']);

    expect($addition->active_key)->toBe($addition->edition_id.'|'.$addition->team_id.'|2026-12-13|war on waste');
});
