<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CoverageAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $round_id
 * @property int $publication_staff_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\CoverageAssignmentFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['round_id', 'publication_staff_id'])]
final class CoverageAssignment extends Model
{
    /** @use HasFactory<CoverageAssignmentFactory> */
    use HasFactory;

    protected static function newFactory(): CoverageAssignmentFactory
    {
        return CoverageAssignmentFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_id' => 'integer',
            'publication_staff_id' => 'integer',
        ];
    }
}
