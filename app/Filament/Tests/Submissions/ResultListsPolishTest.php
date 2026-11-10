<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Components\Labels\ResultLabels;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use App\Filament\Organizer\Resources\ResultMonitor\ResultMonitorResource;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use Carbon\CarbonImmutable;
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
        Filament::setCurrentPanel('organizer');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->organizer()->createOne());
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

    it('tells a published, a scheduled and a withheld final ranking apart and leaves the rest blank', function (): void {
        $factory = ResultVersionFactory::new();
        $published = $factory->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->approved()->published()->createOne();
        $scheduled = $factory->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:30:00', 'UTC'))->createOne();
        $withheld = $factory->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->approved()->state(['release_at' => null])->createOne();
        $pending = $factory->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->underReview()->createOne();

        Livewire::test(ListResultMonitor::class)
            ->assertTableColumnStateSet('publication', 'Published', $published)
            ->assertTableColumnStateSet('publication', 'Release at 14 Dec 16:30', $scheduled)
            ->assertTableColumnStateSet('publication', 'Not published', $withheld)
            ->assertTableColumnStateSet('publication', '', $pending);
    });
});

describe('result feed', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('publication');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->publication()->createOne());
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

    it('shows a withheld result as verified and not published and marks its summary not for publication', function (): void {
        $version = ResultVersionFactory::new()->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->approved()->state(['release_at' => null])->createOne();

        Livewire::test(ListResultFeed::class)
            ->assertSee('VERIFIED')
            ->assertTableColumnStateSet('publication', 'Not published', $version)
            ->assertSee('Not for publication.', false);
    });
});
