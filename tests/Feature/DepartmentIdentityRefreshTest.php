<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\EditDepartment;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Filament\Ssg\Widgets\StandingsByDepartmentChart;
use App\Shared\Authorization\ActorData;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function releasedDemoWorld(): PublicRankingWorld
{
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    Filament::setCurrentPanel('ssg');

    return $world;
}

it('shows a department saved in blue on the SSG chart and the public board at once', function (): void {
    $world = releasedDemoWorld();
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(EditDepartment::class, ['record' => $world->departmentId('CHS')])
        ->fillForm(['color_fill' => '#1D4ED8', 'color_text' => '#FFFFFF', 'color_outline' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(StandingsByDepartmentChart::class)->assertSee('#1D4ED8');

    $board = Releases::decode(get(route('board.standings'))->getContent());

    expect(data_get($board, 'version'))->toBe(2)
        ->and(data_get($board, 'standings.4.department.code'))->toBe('CHS')
        ->and(data_get($board, 'standings.4.department.colors'))->toBe(['fill' => '#1D4ED8', 'text' => '#FFFFFF', 'outline' => null]);
});

it('refuses a forged department edit from a role that may not manage the directory', function (): void {
    $world = releasedDemoWorld();
    actingAs(User::factory()->tvpStaff()->create());

    Livewire::test(EditDepartment::class, ['record' => $world->departmentId('CHS')])->assertForbidden();

    assertDatabaseHas('departments', ['id' => $world->departmentId('CHS'), 'color_fill' => '#FFFFFF']);
    expect(Releases::snapshotCount())->toBe(1);
});
