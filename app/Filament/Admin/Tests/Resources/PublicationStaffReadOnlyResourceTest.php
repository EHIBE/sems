<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Filament\Admin\Resources\PublicationStaff\Pages\ListPublicationStaff;
use App\Filament\Admin\Resources\PublicationStaff\PublicationStaffReadOnlyResource;
use Database\Factories\PublicationStaffFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('lets admin and super admin list the staff of the current edition without any write action', function (User $user): void {
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne();
    actingAs($user);

    Livewire::test(ListPublicationStaff::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$staff]);

    expect(PublicationStaffReadOnlyResource::canCreate())->toBeFalse()
        ->and(PublicationStaffReadOnlyResource::canEdit($staff))->toBeFalse();
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'super admin' => fn (): User => User::factory()->superAdmin()->create(),
]);

it('forbids the roles that may not read publication staff', function (User $user): void {
    actingAs($user);

    expect(PublicationStaffReadOnlyResource::canViewAny())->toBeFalse();
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
]);
