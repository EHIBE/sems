<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use Illuminate\Database\Eloquent\Builder;

final class LatestVersionPerScope
{
    private const string CONDITION = 'version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key)';

    private const string OFFICIAL_CONDITION = 'version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key and newer.state in (?, ?))';

    /**
     * @param  Builder<ResultVersion>  $query
     * @return Builder<ResultVersion> The newest approved or locked version of each scope, the only versions SSG reads (D216)
     */
    public static function official(Builder $query): Builder
    {
        $states = VersionState::officialValues();

        return $query->whereIn('state', $states)->whereRaw(self::OFFICIAL_CONDITION, $states);
    }

    /**
     * @param  Builder<ResultVersion>  $query
     * @return Builder<ResultVersion>
     */
    public static function apply(Builder $query): Builder
    {
        return $query->whereRaw(self::CONDITION);
    }
}
