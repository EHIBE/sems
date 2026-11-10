<?php

declare(strict_types=1);

namespace App\Features\Directory\Models;

use App\Features\Directory\DTOs\CategoryData;
use App\Features\Directory\Models\Traits\Forms\CategoryFormTrait;
use App\Features\Directory\Models\Traits\Tables\CategoryTableTrait;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $color_token
 * @property int $sort
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\CategoryFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['slug', 'name', 'color_token', 'sort'])]
final class Category extends Model
{
    use CategoryFormTrait;
    use CategoryTableTrait;

    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }

    public function toData(): CategoryData
    {
        return new CategoryData(
            id: $this->id,
            slug: $this->slug,
            name: $this->name,
            colorToken: $this->color_token,
            sort: $this->sort,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }
}
