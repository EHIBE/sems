<?php

declare(strict_types=1);

use App\Features\Editions\Actions\ResetRehearsalEditionAction;
use App\Features\Editions\Exceptions\NotARehearsalEditionException;
use App\Features\Notifications\Actions\PurgeNotificationLogAction;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\NotificationLogEntryFactory;

it('deletes the log rows of the edition and keeps every other row', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $other = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    NotificationLogEntryFactory::new()->forEdition($rehearsal->id)->count(3)->create();
    NotificationLogEntryFactory::new()->forEdition($other->id)->count(2)->create();
    NotificationLogEntryFactory::new()->forEdition($real->id)->createOne();
    NotificationLogEntryFactory::new()->forEdition(null)->count(2)->create();

    resolve(PurgeNotificationLogAction::class)->execute($rehearsal->id);

    expect(NotificationLogEntry::query()->where('edition_id', $rehearsal->id)->count())->toBe(0);
    expect(NotificationLogEntry::query()->where('edition_id', $other->id)->count())->toBe(2);
    expect(NotificationLogEntry::query()->where('edition_id', $real->id)->count())->toBe(1);
    expect(NotificationLogEntry::query()->whereNull('edition_id')->count())->toBe(2);
});

it('does nothing for an edition without log rows', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    NotificationLogEntryFactory::new()->forEdition(null)->createOne();

    resolve(PurgeNotificationLogAction::class)->execute($rehearsal->id);

    expect(NotificationLogEntry::query()->count())->toBe(1);
});

it('is run by the rehearsal reset, which keeps the log of a real edition', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    NotificationLogEntryFactory::new()->forEdition($rehearsal->id)->count(4)->create();
    NotificationLogEntryFactory::new()->forEdition($real->id)->count(2)->create();
    $actor = NotificationWorld::actor(Role::JpgAdmin)->toActorData();

    resolve(ResetRehearsalEditionAction::class)->execute($actor, $rehearsal->id);

    expect(NotificationLogEntry::query()->where('edition_id', $rehearsal->id)->count())->toBe(0);
    expect(NotificationLogEntry::query()->where('edition_id', $real->id)->count())->toBe(2);
});

it('leaves the rows of a real edition alone because the reset refuses to run against it', function (): void {
    $real = EditionFactory::new()->real()->createOne();
    NotificationLogEntryFactory::new()->forEdition($real->id)->count(2)->create();
    $actor = NotificationWorld::actor(Role::JpgAdmin)->toActorData();

    $attempt = function () use ($actor, $real): void {
        resolve(ResetRehearsalEditionAction::class)->execute($actor, $real->id);
    };

    expect($attempt)->toThrow(NotARehearsalEditionException::class);
    expect(NotificationLogEntry::query()->where('edition_id', $real->id)->count())->toBe(2);
});
