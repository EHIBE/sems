<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models;

use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Traits\Forms\SlideFormTrait;
use App\Features\PublicRanking\Models\Traits\Tables\SlideTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\SlideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property SlideKind $kind
 * @property string|null $image_path
 * @property string|null $image_alt
 * @property int|null $duration_seconds
 * @property int $position
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\SlideFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['image_path', 'image_alt', 'duration_seconds', 'position', 'is_active'])]
final class Slide extends Model
{
    /** @use HasFactory<SlideFactory> */
    use HasFactory;

    use SlideFormTrait;
    use SlideTableTrait;

    protected $table = 'public_slides';

    public function durationSeconds(): int
    {
        return $this->duration_seconds ?? $this->kind->defaultSeconds();
    }

    /**
     * @return array{kind: string, image_alt: string|null, duration_seconds: int|null, position: int, is_active: bool}
     */
    public function auditValues(): array
    {
        return [
            'kind' => $this->kind->value,
            'image_alt' => $this->image_alt,
            'duration_seconds' => $this->duration_seconds,
            'position' => $this->position,
            'is_active' => $this->is_active,
        ];
    }

    protected static function newFactory(): SlideFactory
    {
        return SlideFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => SlideKind::class,
            'duration_seconds' => 'integer',
            'position' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
