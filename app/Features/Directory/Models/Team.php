<?php

declare(strict_types=1);

namespace App\Features\Directory\Models;

use App\Features\Directory\DTOs\TeamData;
use App\Features\Directory\Models\Traits\Forms\TeamFormTrait;
use App\Features\Directory\Models\Traits\Tables\TeamTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $squad_name
 * @property string $color_fill
 * @property string $color_text
 * @property string|null $color_outline
 * @property string|null $logo_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 *
 * @method static \Database\Factories\TeamFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Team onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Team withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Team withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['code', 'name', 'squad_name', 'color_fill', 'color_text', 'color_outline'])]
final class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;
    use SoftDeletes;

    use TeamFormTrait;

    use TeamTableTrait;

    protected static function newFactory(): TeamFactory
    {
        return TeamFactory::new();
    }

    public function toData(): TeamData
    {
        return new TeamData(
            id: $this->id,
            code: $this->code,
            name: $this->name,
            squadName: $this->squad_name,
            colorFill: $this->color_fill,
            colorText: $this->color_text,
            colorOutline: $this->color_outline,
            logoPath: $this->logo_path,
        );
    }
}
