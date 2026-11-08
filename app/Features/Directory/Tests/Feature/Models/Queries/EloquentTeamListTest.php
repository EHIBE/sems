<?php

declare(strict_types=1);

use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\DTOs\TeamData;
use App\Features\Directory\Models\Queries\EloquentTeamList;
use App\Features\Directory\Models\Team;

it('binds the team list contract to the Eloquent implementation', function (): void {
    expect(app(TeamList::class))->toBeInstanceOf(EloquentTeamList::class);
});

it('lists teams by code as data objects', function (): void {
    foreach (['SHS', 'BC', 'CHS', 'CEAT', 'CEAS'] as $code) {
        Team::factory()->create(['code' => $code]);
    }

    $teams = app(TeamList::class)->all();

    expect($teams)->each->toBeInstanceOf(TeamData::class)
        ->and(array_map(fn (TeamData $team): string => $team->code, $teams))
        ->toBe(['BC', 'CEAS', 'CEAT', 'CHS', 'SHS']);
});

it('lists no teams as an empty array', function (): void {
    expect(app(TeamList::class)->all())->toBe([]);
});

it('leaves soft-deleted teams out of the list and the lookups', function (): void {
    $kept = Team::factory()->create(['code' => 'BC']);
    $removed = Team::factory()->trashed()->create(['code' => 'CHS']);
    $list = app(TeamList::class);

    expect(array_map(fn (TeamData $team): int => $team->id, $list->all()))->toBe([$kept->id])
        ->and($list->find($removed->id))->toBeNull()
        ->and($list->exists($removed->id))->toBeFalse();
});

it('finds a team with every documented field', function (): void {
    $team = Team::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'squad_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    $found = app(TeamList::class)->find($team->id);

    expect($found)->toEqual(new TeamData(
        id: $team->id,
        code: 'CHS',
        name: 'College of Health Sciences',
        squadName: 'White Wolves',
        colorFill: '#FFFFFF',
        colorText: '#000000',
        colorOutline: '#6B7280',
        logoPath: 'logos/chs.png',
    ));
});

it('returns null for a team that does not exist', function (): void {
    expect(app(TeamList::class)->find(999))->toBeNull();
});

it('tells whether a team exists', function (): void {
    $team = Team::factory()->create();
    $list = app(TeamList::class);

    expect($list->exists($team->id))->toBeTrue()
        ->and($list->exists($team->id + 1))->toBeFalse();
});
