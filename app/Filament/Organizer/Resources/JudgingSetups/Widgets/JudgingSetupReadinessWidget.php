<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Widgets;

use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\JudgingSetup;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Organizer\Resources\JudgingSetups\JudgingSetupResource;
use Filament\Support\Icons\Heroicon;

final class JudgingSetupReadinessWidget extends ReadingRowsWidget
{
    public static function canView(): bool
    {
        return JudgingSetupResource::canViewAny();
    }

    protected function heading(): string
    {
        return 'Judging readiness';
    }

    protected function description(): string
    {
        return 'Judged events of the current edition. Judges cannot score an event until its setup is ready.';
    }

    protected function rows(): array
    {
        $setups = JudgingSetupResource::getEloquentQuery()->get();
        $incomplete = $setups->filter(static fn (JudgingSetup $setup): bool => ! $setup->scale() instanceof ScaleData || self::count($setup, 'criteria_count') === 0)->count();
        $unset = $setups->filter(static fn (JudgingSetup $setup): bool => $setup->method === JudgeMethod::Unset)->count();
        $noJudges = $setups->filter(static fn (JudgingSetup $setup): bool => self::count($setup, 'active_judges_count') === 0)->count();
        $ready = $setups->filter(static fn (JudgingSetup $setup): bool => $setup->scale() instanceof ScaleData && self::count($setup, 'criteria_count') > 0 && $setup->method !== JudgeMethod::Unset && self::count($setup, 'active_judges_count') > 0)->count();

        return [
            $this->row('Setup incomplete', $incomplete, 'No score scale or no criteria yet', Heroicon::OutlinedWrenchScrewdriver, 'warning'),
            $this->row('Method not set', $unset, "Choose how the judges' scores combine", Heroicon::OutlinedCalculator, 'warning'),
            $this->row('No judges assigned', $noJudges, 'Assign at least one judge', Heroicon::OutlinedUserMinus, 'danger'),
            $this->row('Ready', $ready, 'Of '.$setups->count().' judged events', Heroicon::OutlinedCheckBadge, 'success'),
        ];
    }

    private static function count(JudgingSetup $setup, string $attribute): int
    {
        $value = $setup->getAttribute($attribute);

        return is_numeric($value) ? (int) $value : 0;
    }
}
