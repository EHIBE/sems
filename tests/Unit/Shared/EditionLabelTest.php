<?php

declare(strict_types=1);

use App\Shared\Filament\EditionLabel;

it('marks a rehearsal edition once, as a suffix of the heading', function (): void {
    expect(EditionLabel::heading('Release status', true))->toBe('Release status (Rehearsal)')
        ->and(EditionLabel::heading('Release status', false))->toBe('Release status');
});
