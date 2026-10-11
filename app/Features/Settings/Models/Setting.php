<?php

declare(strict_types=1);

namespace App\Features\Settings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $edition_id
 * @property int|null $edition_scope
 * @property string $key
 * @property array<array-key, mixed> $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'key', 'value'])]
final class Setting extends Model
{
    protected $table = 'settings';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
