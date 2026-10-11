<?php

declare(strict_types=1);

use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Filament\Jpg\Pages\BackupPage;
use App\Features\Health\Filament\Jpg\Pages\FailedJobsPage;
use App\Features\Health\Filament\Jpg\Pages\HealthPage;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    HealthWorld::freezeClock();
    Filament::setCurrentPanel('jpg');
    Storage::fake('backups');
});

it('puts every health page in the System group with its own sort', function (): void {
    $pages = [HealthPage::class, FailedJobsPage::class, BackupPage::class];
    $sorts = array_map(static fn (string $page): ?int => $page::getNavigationSort(), $pages);

    foreach ($pages as $page) {
        expect($page::getNavigationGroup())->toBe(PanelNavigationGroup::System);
    }

    expect($sorts)->toBe([10, 20, 30])
        ->and(array_unique($sorts))->toHaveCount(3);
});

it('gives every health status a label, a colour and an icon', function (HealthStatus $status, string $label, string $color): void {
    expect($status)->toBeInstanceOf(HasLabel::class)
        ->and($status)->toBeInstanceOf(HasColor::class)
        ->and($status)->toBeInstanceOf(HasIcon::class)
        ->and($status->getLabel())->toBe($label)
        ->and($status->getColor())->toBe($color)
        ->and($status->getIcon())->not->toBeNull();
})->with([
    'ok' => [HealthStatus::Ok, 'OK', 'success'],
    'warning' => [HealthStatus::Warning, 'Warning', 'warning'],
    'critical' => [HealthStatus::Critical, 'Critical', 'danger'],
]);

it('shows the nine cards in a grid that divides evenly', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(HealthPage::class)
        ->assertSee('Queue, scheduler, release, realtime, backup and disk readings.')
        ->assertSeeHtml('--cols-xl: repeat(3, minmax(0, 1fr))');
});

it('shows the failed job name with its error under it and hides the id by default', function (): void {
    QueueRows::failed('uuid-1', displayName: 'App\\Jobs\\SendReminder');
    actingAs(Users::with(Role::JpgAdmin));

    $component = Livewire::test(FailedJobsPage::class)
        ->assertSee('App\\Jobs\\SendReminder')
        ->assertSee('RuntimeException: The mailer refused the message');

    $page = $component->instance();
    assert($page instanceof HasTable);
    $table = $page->getTable();

    expect($table->getColumns()['id']->isToggledHiddenByDefault())->toBeTrue()
        ->and($table->getDefaultSortColumn())->toBe('failed_at')
        ->and($table->getDefaultSortDirection())->toBe('desc');
});

it('shows the backup disk state as a badge and describes the table', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(BackupPage::class)
        ->assertSee('Backup disks')
        ->assertSee('Reachable')
        ->assertSee('Schedule');
});
