<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource;
use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource\Pages\ListResultMonitor;
use App\Features\Submissions\Filament\Support\ResultLabels;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource\Pages\ListResultFeed;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Filament\PanelNavigationGroup;
use Database\Factories\CategoryFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('gives every version state a label, a colour and an icon', function (): void {
    $colours = ['primary', 'info', 'success', 'warning', 'danger', 'gray'];

    foreach (VersionState::cases() as $state) {
        expect($state)->toBeInstanceOf(HasLabel::class)
            ->and($state)->toBeInstanceOf(HasColor::class)
            ->and($state)->toBeInstanceOf(HasIcon::class)
            ->and($state->getLabel())->toBe($state->label())
            ->and($colours)->toContain($state->getColor())
            ->and(ResultLabels::stateColor($state))->toBe($state->getColor())
            ->and($state->getIcon())->toBeInstanceOf(Heroicon::class);
    }

    expect(VersionState::Approved->getColor())->toBe('success')
        ->and(VersionState::Rejected->getColor())->toBe('danger')
        ->and(VersionState::UnderReview->getColor())->toBe('warning')
        ->and(VersionState::Submitted->getColor())->toBe('info')
        ->and(VersionState::Superseded->getColor())->toBe('gray');
});

it('puts both result screens in the Results navigation group', function (): void {
    expect(ResultMonitorResource::getNavigationGroup())->toBe(PanelNavigationGroup::Results)
        ->and(ResultMonitorResource::getNavigationSort())->toBe(10)
        ->and(ResultFeedResource::getNavigationGroup())->toBe(PanelNavigationGroup::Results)
        ->and(ResultFeedResource::getNavigationSort())->toBe(10);
});

describe('result monitor', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('ssg');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->ssgOfficer()->createOne());
    });

    it('shows an empty state with an explanation', function (): void {
        SubmissionsWorld::event(entries: 2);

        Livewire::test(ListResultMonitor::class)
            ->assertSee('No results have been submitted yet')
            ->assertSee('Results entered by volunteers for the current edition appear here');
    });

    it('shows the category under the event and the state as an enum badge', function (): void {
        $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
        $event = SubmissionsWorld::event(entries: 2);
        DB::table('events')->where('id', $event->eventId)->update(['name' => 'Basketball', 'category_id' => $category->id]);
        $version = ResultVersionFactory::new()->forEvent($event->eventId)->underReview()->createOne();

        $component = Livewire::test(ListResultMonitor::class)
            ->assertCanSeeTableRecords([$version])
            ->assertSee('Basketball')
            ->assertSee('Sports');

        $component->assertTableColumnFormattedStateSet('state', 'Under review', $version);
    });
});

describe('result feed', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('tvp');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->tvpStaff()->createOne());
    });

    it('shows an empty state with an explanation', function (): void {
        SubmissionsWorld::event(entries: 2);

        Livewire::test(ListResultFeed::class)
            ->assertSee('Nothing has been submitted yet')
            ->assertSee('Results appear here as soon as volunteers submit them');
    });

    it('shows the category under the event and keeps the category column available', function (): void {
        $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
        $event = SubmissionsWorld::event(entries: 2);
        DB::table('events')->where('id', $event->eventId)->update(['name' => 'Basketball', 'category_id' => $category->id]);
        $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved()->createOne();

        $component = Livewire::test(ListResultFeed::class)
            ->assertCanSeeTableRecords([$version])
            ->assertSee('Basketball')
            ->assertSee('Sports')
            ->assertSee('VERIFIED');

        $component->assertTableColumnStateSet('category', 'Sports', $version);
    });
});
