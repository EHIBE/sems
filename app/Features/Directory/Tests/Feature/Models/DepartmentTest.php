<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Department;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;

use function Pest\Laravel\assertSoftDeleted;

it('rejects a second department with the same code', function (): void {
    Department::factory()->create(['code' => 'BC']);

    expect(fn (): Department => Department::factory()->create(['code' => 'BC']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('rejects the code of a soft-deleted department too', function (): void {
    Department::factory()->trashed()->create(['code' => 'BC']);

    expect(fn (): Department => Department::factory()->create(['code' => 'BC']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows two departments to share a name and a team name', function (): void {
    Department::factory()->create(['code' => 'AAA', 'name' => 'Same', 'team_name' => 'Same']);

    $second = Department::factory()->create(['code' => 'BBB', 'name' => 'Same', 'team_name' => 'Same']);

    expect($second->exists)->toBeTrue();
});

it('soft deletes a department and keeps the users that belong to it linked', function (): void {
    $department = Department::factory()->create();
    $volunteer = User::factory()->volunteer()->inDepartment($department->id)->create();

    $department->delete();

    assertSoftDeleted($department);
    expect(Department::query()->find($department->id))->toBeNull()
        ->and(Department::withTrashed()->find($department->id))->not->toBeNull()
        ->and($volunteer->fresh()?->department_id)->toBe($department->id);
});

it('mass assigns only the documented columns', function (): void {
    expect(fn (): Department => new Department(['logo_path' => 'logos/bc.png']))
        ->toThrow(MassAssignmentException::class);

    $department = new Department([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    expect($department->code)->toBe('BC')
        ->and($department->color_outline)->toBeNull();
});

it('builds the department data object from the stored columns', function (): void {
    $department = Department::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    $data = $department->toData();

    expect($data->id)->toBe($department->id)
        ->and($data->code)->toBe('CHS')
        ->and($data->name)->toBe('College of Health Sciences')
        ->and($data->teamName)->toBe('White Wolves')
        ->and($data->colorFill)->toBe('#FFFFFF')
        ->and($data->colorText)->toBe('#000000')
        ->and($data->colorOutline)->toBe('#6B7280')
        ->and($data->logoPath)->toBe('logos/chs.png');
});
