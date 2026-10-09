<?php

declare(strict_types=1);

use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Models\Queries\EloquentDepartmentList;

it('binds the department list contract to the Eloquent implementation', function (): void {
    expect(app(DepartmentList::class))->toBeInstanceOf(EloquentDepartmentList::class);
});

it('lists departments by code as data objects', function (): void {
    foreach (['SHS', 'BC', 'CHS', 'CEAT', 'CEAS'] as $code) {
        Department::factory()->create(['code' => $code]);
    }

    $departments = app(DepartmentList::class)->all();

    expect($departments)->each->toBeInstanceOf(DepartmentData::class)
        ->and(array_map(fn (DepartmentData $department): string => $department->code, $departments))
        ->toBe(['BC', 'CEAS', 'CEAT', 'CHS', 'SHS']);
});

it('lists no departments as an empty array', function (): void {
    expect(app(DepartmentList::class)->all())->toBe([]);
});

it('leaves soft-deleted departments out of the list and the lookups', function (): void {
    $kept = Department::factory()->create(['code' => 'BC']);
    $removed = Department::factory()->trashed()->create(['code' => 'CHS']);
    $list = app(DepartmentList::class);

    expect(array_map(fn (DepartmentData $department): int => $department->id, $list->all()))->toBe([$kept->id])
        ->and($list->find($removed->id))->toBeNull()
        ->and($list->exists($removed->id))->toBeFalse();
});

it('finds a department with every documented field', function (): void {
    $department = Department::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    $found = app(DepartmentList::class)->find($department->id);

    expect($found)->toEqual(new DepartmentData(
        id: $department->id,
        code: 'CHS',
        name: 'College of Health Sciences',
        teamName: 'White Wolves',
        colorFill: '#FFFFFF',
        colorText: '#000000',
        colorOutline: '#6B7280',
        logoPath: 'logos/chs.png',
    ));
});

it('returns null for a department that does not exist', function (): void {
    expect(app(DepartmentList::class)->find(999))->toBeNull();
});

it('tells whether a department exists', function (): void {
    $department = Department::factory()->create();
    $list = app(DepartmentList::class);

    expect($list->exists($department->id))->toBeTrue()
        ->and($list->exists($department->id + 1))->toBeFalse();
});
