<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Team;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;

use function Pest\Laravel\assertSoftDeleted;

it('rejects a second team with the same code', function (): void {
    Team::factory()->create(['code' => 'BC']);

    expect(fn (): Team => Team::factory()->create(['code' => 'BC']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('rejects the code of a soft-deleted team too', function (): void {
    Team::factory()->trashed()->create(['code' => 'BC']);

    expect(fn (): Team => Team::factory()->create(['code' => 'BC']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows two teams to share a name and a squad name', function (): void {
    Team::factory()->create(['code' => 'AAA', 'name' => 'Same', 'squad_name' => 'Same']);

    $second = Team::factory()->create(['code' => 'BBB', 'name' => 'Same', 'squad_name' => 'Same']);

    expect($second->exists)->toBeTrue();
});

it('soft deletes a team and keeps the users that belong to it linked', function (): void {
    $team = Team::factory()->create();
    $volunteer = User::factory()->volunteer()->inTeam($team->id)->create();

    $team->delete();

    assertSoftDeleted($team);
    expect(Team::query()->find($team->id))->toBeNull()
        ->and(Team::withTrashed()->find($team->id))->not->toBeNull()
        ->and($volunteer->fresh()?->team_id)->toBe($team->id);
});

it('mass assigns only the documented columns', function (): void {
    expect(fn (): Team => new Team(['logo_path' => 'logos/bc.png']))
        ->toThrow(MassAssignmentException::class);

    $team = new Team([
        'code' => 'BC',
        'name' => 'Business College',
        'squad_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    expect($team->code)->toBe('BC')
        ->and($team->color_outline)->toBeNull();
});

it('builds the team data object from the stored columns', function (): void {
    $team = Team::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'squad_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    $data = $team->toData();

    expect($data->id)->toBe($team->id)
        ->and($data->code)->toBe('CHS')
        ->and($data->name)->toBe('College of Health Sciences')
        ->and($data->squadName)->toBe('White Wolves')
        ->and($data->colorFill)->toBe('#FFFFFF')
        ->and($data->colorText)->toBe('#000000')
        ->and($data->colorOutline)->toBe('#6B7280')
        ->and($data->logoPath)->toBe('logos/chs.png');
});

it('gives a logo url only for a team logo file under images/teams', function (?string $logoPath, ?string $logoUrl): void {
    $data = Team::factory()->create(['logo_path' => $logoPath])->toData();

    expect($data->logoUrl())->toBe($logoUrl);
})->with([
    'a seeded logo' => ['images/teams/ceat.webp', '/images/teams/ceat.webp'],
    'no logo' => [null, null],
    'another folder' => ['logos/chs.png', null],
    'a path that climbs out' => ['images/teams/../../.env', null],
    'an absolute url' => ['https://example.com/images/teams/bc.webp', null],
]);
