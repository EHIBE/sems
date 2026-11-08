<?php

declare(strict_types=1);

namespace App\Features\Directory\Models;

use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Directory\Models\Traits\Forms\DepartmentFormTrait;
use App\Features\Directory\Models\Traits\Tables\DepartmentTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $team_name
 * @property string $color_fill
 * @property string $color_text
 * @property string|null $color_outline
 * @property string|null $logo_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 *
 * @method static \Database\Factories\DepartmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Department onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Department withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Department withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['code', 'name', 'team_name', 'color_fill', 'color_text', 'color_outline'])]
final class Department extends Model
{
    use DepartmentFormTrait;
    use DepartmentTableTrait;

    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    use SoftDeletes;

    protected static function newFactory(): DepartmentFactory
    {
        return DepartmentFactory::new();
    }

    public function toData(): DepartmentData
    {
        return new DepartmentData(
            id: $this->id,
            code: $this->code,
            name: $this->name,
            teamName: $this->team_name,
            colorFill: $this->color_fill,
            colorText: $this->color_text,
            colorOutline: $this->color_outline,
            logoPath: $this->logo_path,
        );
    }
}
