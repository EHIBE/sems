<?php

declare(strict_types=1);

use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Enums\NotificationType;
use Carbon\CarbonImmutable;

it('exposes exactly the payload fields of docs/13 with an ISO 8601 time and offset', function (): void {
    $message = new NotificationMessage(
        type: NotificationType::ResultApproved,
        editionId: 3,
        editionName: 'NDDU Intramurals 2026',
        eventName: 'Basketball',
        category: 'Sports',
        status: 'Verified',
        summary: 'Basketball final ranking verified. Public release at 16:05.',
        url: 'https://sems.example/tabulator/review/41',
        occurredAt: CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC')->setTimezone('Asia/Manila'),
    );

    expect($message->toPayload())->toBe([
        'type' => 'result.approved',
        'edition' => 'NDDU Intramurals 2026',
        'event' => 'Basketball',
        'category' => 'Sports',
        'status' => 'Verified',
        'summary' => 'Basketball final ranking verified. Public release at 16:05.',
        'url' => 'https://sems.example/tabulator/review/41',
        'occurred_at' => '2026-12-14T16:05:00+08:00',
    ]);
});

it('keeps the edition id out of the payload', function (): void {
    $message = new NotificationMessage(
        NotificationType::HealthAlert,
        null,
        null,
        null,
        null,
        'Warning',
        'The queue is late.',
        'https://sems.example/admin',
        CarbonImmutable::parse('2026-12-14 08:05:00', 'Asia/Manila'),
    );

    expect(array_keys($message->toPayload()))->not->toContain('edition_id');
    expect($message->toPayload()['edition'])->toBeNull();
});
