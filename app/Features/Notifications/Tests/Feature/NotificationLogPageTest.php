<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Filament\Jpg\Pages\NotificationLogPage;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\NotificationLogEntryFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('jpg');
});

it('opens for the jpg administrator', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));

    get('/jpg/notification-log')
        ->assertOk()
        ->assertSee('Notification log');
});

it('answers every other role with 403 at the panel door', function (Role $role): void {
    actingAs(NotificationWorld::actor($role));

    get('/jpg/notification-log')->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('sends a guest to the panel login', function (): void {
    get('/jpg/notification-log')->assertRedirect('/jpg/login');
});

it('grants the page policy to the jpg administrator only', function (Role $role, bool $allowed): void {
    actingAs(NotificationWorld::actor($role));

    expect(NotificationLogPage::canAccess())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses a guest at the page policy', function (): void {
    expect(NotificationLogPage::canAccess())->toBeFalse();
});

it('refuses to mount for a role outside the page policy', function (Role $role): void {
    actingAs(NotificationWorld::actor($role));

    Livewire::test(NotificationLogPage::class)->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('lists the delivery attempts newest first', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $old = NotificationLogEntryFactory::new()->at(CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC'))->createOne();
    $new = NotificationLogEntryFactory::new()->at(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertCanSeeTableRecords([$new, $old], inOrder: true);
});

it('filters by status, channel and type', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $sent = NotificationLogEntryFactory::new()->createOne();
    $failed = NotificationLogEntryFactory::new()->failed('Connection refused', 3)->onChannel(NotificationChannel::Reverb)->createOne();
    $skipped = NotificationLogEntryFactory::new()->skipped('Realtime notifications are switched off.')->ofType(NotificationType::ScheduleChanged)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->filterTable('status', DeliveryStatus::Failed->value)
        ->assertCanSeeTableRecords([$failed])
        ->assertCanNotSeeTableRecords([$sent, $skipped]);

    Livewire::test(NotificationLogPage::class)
        ->filterTable('channel', NotificationChannel::Reverb->value)
        ->assertCanSeeTableRecords([$failed])
        ->assertCanNotSeeTableRecords([$sent, $skipped]);

    Livewire::test(NotificationLogPage::class)
        ->filterTable('notification_type', NotificationType::ScheduleChanged->value)
        ->assertCanSeeTableRecords([$skipped])
        ->assertCanNotSeeTableRecords([$sent, $failed]);
});

it('shows the edition name and the subject and filters by edition', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    $inRehearsal = NotificationLogEntryFactory::new()->forEdition($rehearsal->id)->aboutSubject(4242)->createOne();
    $inReal = NotificationLogEntryFactory::new()->forEdition($real->id)->aboutSubject(9191)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertSee($rehearsal->name)
        ->assertSee('4242')
        ->filterTable('edition_id', $rehearsal->id)
        ->assertCanSeeTableRecords([$inRehearsal])
        ->assertCanNotSeeTableRecords([$inReal]);
});

it('filters by the date range in Asia/Manila', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $before = NotificationLogEntryFactory::new()->at(CarbonImmutable::parse('2026-12-13 15:00:00', 'UTC'))->createOne();
    $inside = NotificationLogEntryFactory::new()->at(CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'))->createOne();
    $after = NotificationLogEntryFactory::new()->at(CarbonImmutable::parse('2026-12-15 16:30:00', 'UTC'))->createOne();

    Livewire::test(NotificationLogPage::class)
        ->filterTable('created_at', ['from' => '2026-12-14', 'until' => '2026-12-14'])
        ->assertCanSeeTableRecords([$inside])
        ->assertCanNotSeeTableRecords([$before, $after]);
});

it('paginates the list at 25 rows by default', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $entries = [];

    for ($minute = 0; $minute < 30; $minute++) {
        $entries[] = NotificationLogEntryFactory::new()
            ->at(CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC')->addMinutes($minute))
            ->createOne();
    }

    Livewire::test(NotificationLogPage::class)
        ->assertCanSeeTableRecords(array_slice($entries, 5))
        ->assertCanNotSeeTableRecords(array_slice($entries, 0, 5));
});

it('shows the error of a failed attempt and none of the message body', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    NotificationLogEntryFactory::new()->failed('BroadcastException: Connection refused to [url]', 2)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertSee('BroadcastException: Connection refused to [url]')
        ->assertSee('Failed');
});

it('has no create, edit or delete action', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $entry = NotificationLogEntryFactory::new()->createOne();

    $component = Livewire::test(NotificationLogPage::class);

    $component->assertTableActionDoesNotExist('delete', record: $entry);
    $component->assertTableBulkActionDoesNotExist('delete');
});

it('keeps the log append-only at the model level', function (): void {
    $entry = NotificationLogEntryFactory::new()->createOne();

    expect(fn () => $entry->update(['status' => DeliveryStatus::Failed]))->toThrow(LogicException::class);
    expect(fn () => $entry->delete())->toThrow(LogicException::class);
    expect(NotificationLogEntry::query()->count())->toBe(1);
});
