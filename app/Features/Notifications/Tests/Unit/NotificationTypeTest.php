<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\NotificationType;

it('has a unique dotted value, a label, a status and a tone for every type', function (): void {
    $values = [];

    foreach (NotificationType::cases() as $type) {
        expect($type->value)->toMatch('/^[a-z_]+\.[a-z_]+$/');
        expect($type->label())->not->toBe('');
        expect($type->status())->not->toBe('');
        expect($type->tone())->toBeIn(['success', 'info', 'warning', 'danger']);
        $values[] = $type->value;
    }

    expect($values)->toHaveCount(count(array_unique($values)));
});

it('uses the documented type for an approved result', function (): void {
    expect(NotificationType::ResultApproved->value)->toBe('result.approved');
    expect(NotificationType::ResultApproved->status())->toBe('Verified');
});

it('labels an approved and a locked result as verified like the glossary says', function (): void {
    expect(NotificationType::ResultApproved->status())->toBe('Verified');
    expect(NotificationType::ResultLocked->status())->toBe('Verified');
});

it('covers the twenty-two notices of the feature map', function (): void {
    expect(NotificationType::cases())->toHaveCount(22);
});
