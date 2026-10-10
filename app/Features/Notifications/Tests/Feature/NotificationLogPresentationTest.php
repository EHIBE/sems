<?php

declare(strict_types=1);

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Filament\Jpg\Pages\NotificationLogPage;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Database\Factories\EditionFactory;
use Database\Factories\NotificationLogEntryFactory;
use Filament\Facades\Filament;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Contracts\HasTable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('jpg');
});

it('puts the notification log in the System navigation group', function (): void {
    expect(NotificationLogPage::getNavigationGroup())->toBe(PanelNavigationGroup::System);
});

it('gives every delivery status a label, a colour and an icon', function (DeliveryStatus $status, string $label, string $color): void {
    expect($status)->toBeInstanceOf(HasLabel::class)
        ->and($status)->toBeInstanceOf(HasColor::class)
        ->and($status)->toBeInstanceOf(HasIcon::class)
        ->and($status->getLabel())->toBe($label)
        ->and($status->getColor())->toBe($color)
        ->and($status->getIcon())->not->toBeNull();
})->with([
    'sent' => [DeliveryStatus::Sent, 'Sent', 'success'],
    'failed' => [DeliveryStatus::Failed, 'Failed', 'danger'],
    'skipped' => [DeliveryStatus::Skipped, 'Skipped', 'gray'],
]);

it('gives every channel a label, a colour and an icon', function (): void {
    foreach (NotificationChannel::cases() as $channel) {
        expect($channel->getLabel())->toBe($channel->label())
            ->and($channel->getColor())->toBeIn(['gray', 'primary', 'info'])
            ->and($channel->getIcon())->not->toBeNull();
    }
});

it('colours internal and external channels apart', function (): void {
    expect(NotificationChannel::Database->getColor())->toBe('gray')
        ->and(NotificationChannel::Reverb->getColor())->toBe('primary')
        ->and(NotificationChannel::Telegram->getColor())->toBe('info');
});

it('shows the channel and status badges with their labels', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    NotificationLogEntryFactory::new()->failed('Connection refused', 3)->onChannel(NotificationChannel::Reverb)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertSee('Reverb')
        ->assertSee('Failed')
        ->assertSee('Connection refused');
});

it('labels the edition of a rehearsal entry', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    NotificationLogEntryFactory::new()->forEdition($rehearsal->id)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertSee($rehearsal->name)
        ->assertSee('Rehearsal edition');
});

it('does not label the edition of a real entry as a rehearsal', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));
    $real = EditionFactory::new()->real()->createOne();
    NotificationLogEntryFactory::new()->forEdition($real->id)->createOne();

    Livewire::test(NotificationLogPage::class)
        ->assertSee($real->name)
        ->assertDontSee('Rehearsal edition');
});

it('says what an empty log holds', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));

    Livewire::test(NotificationLogPage::class)
        ->assertSee('No notification attempts match')
        ->assertSee('Every delivery attempt on every channel is listed here, newest first.');
});

it('hides the subject id column until it is switched on', function (): void {
    actingAs(NotificationWorld::actor(Role::JpgAdmin));

    $page = Livewire::test(NotificationLogPage::class)->instance();
    assert($page instanceof HasTable);
    $columns = $page->getTable()->getColumns();

    expect($columns)->toHaveKey('subject_id')
        ->and($columns['subject_id']->isToggleable())->toBeTrue()
        ->and($columns['subject_id']->isToggledHiddenByDefault())->toBeTrue();
});
