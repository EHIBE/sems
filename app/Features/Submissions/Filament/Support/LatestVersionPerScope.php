<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Support;

use App\Features\Submissions\Models\ResultVersion;
use Illuminate\Database\Eloquent\Builder;

final class LatestVersionPerScope
{
    private const string CONDITION = 'version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key)';

    /**
     * @param  Builder<ResultVersion>  $query
     * @return Builder<ResultVersion>
     */
    public static function apply(Builder $query): Builder
    {
        return $query->whereRaw(self::CONDITION);
    }
}
