<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class EditionScope
{
    public static function current(): ?EditionData
    {
        return resolve(CurrentEdition::class)->resolve();
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $column = 'edition_id'): Builder
    {
        $edition = self::current();

        if (! $edition instanceof EditionData) {
            return $query->whereKey([]);
        }

        return $query->where($column, $edition->id);
    }
}
