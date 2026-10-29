<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Support;

use App\Features\Submissions\Enums\ResultPathStep;
use App\Features\Submissions\Models\ResultVersion;
use Illuminate\Contracts\View\View;

final class ResultPath
{
    public static function of(ResultVersion $version): ?View
    {
        $step = ResultPathStep::of($version->state, $version->published_at !== null);

        return $step instanceof ResultPathStep ? view('filament.components.result-path', ['current' => $step->value]) : null;
    }
}
