<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\JudgeTallyPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $judge_assignment_id
 * @property int $round_id
 * @property int $revision
 * @property int $entered_by
 * @property string $disk
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property string $sha256
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\JudgeTallyPhotoFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['judge_assignment_id', 'round_id', 'revision', 'entered_by', 'disk', 'path', 'mime', 'size', 'sha256'])]
final class JudgeTallyPhoto extends Model
{
    /** @use HasFactory<JudgeTallyPhotoFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): JudgeTallyPhotoFactory
    {
        return JudgeTallyPhotoFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A paper tally photo');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A paper tally photo');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'judge_assignment_id' => 'integer',
            'round_id' => 'integer',
            'revision' => 'integer',
            'entered_by' => 'integer',
            'size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
