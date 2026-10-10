<?php

declare(strict_types=1);

namespace App\Features\Judging\Models;

use App\Features\Judging\Enums\JudgeMethod;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\TabulationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $round_id
 * @property JudgeMethod $method
 * @property string $inputs_hash
 * @property array<array-key, mixed> $output
 * @property int $result_version_id
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\TabulationFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['round_id', 'method', 'inputs_hash', 'output', 'result_version_id'])]
final class Tabulation extends Model
{
    /** @use HasFactory<TabulationFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): TabulationFactory
    {
        return TabulationFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A tabulation');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A tabulation');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round_id' => 'integer',
            'method' => JudgeMethod::class,
            'output' => 'array',
            'result_version_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
