<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Judging\Models\JudgeScore;
use App\Filament\Components\Infolists\JudgeScoresBreakdown;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Authorization\Actor;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

final class JudgeScoresAction
{
    /**
     * @param  Closure(mixed): ?array{0: int, 1: int}  $roundOf  The event id and round id of a record, null when it has no judged round
     * @param  Closure(mixed): string  $headingOf
     */
    public static function make(Closure $roundOf, Closure $headingOf, string $name = 'viewScores'): Action
    {
        return self::slideOver($name)
            ->modalHeading(static fn (mixed $record): string => 'Judge scores: '.$headingOf($record))
            ->schema(static function (mixed $record) use ($roundOf): array {
                $round = $roundOf($record);

                return $round === null
                    ? JudgeScoresBreakdown::components(0, 0, false)
                    : JudgeScoresBreakdown::components($round[0], $round[1], self::isTabulatorPanel());
            });
    }

    /**
     * @param  Closure(): array<string, array{0: int, 1: int}>  $segments  The event id and round id of each judged segment, keyed by its label
     */
    public static function forSegments(Closure $segments, string $heading): Action
    {
        return self::slideOver('segmentScores')
            ->modalHeading('Judge scores: '.$heading)
            ->schema(static fn (): array => JudgeScoresBreakdown::segmentTabs($segments(), self::isTabulatorPanel()));
    }

    public static function allows(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', JudgeScore::class);
    }

    private static function slideOver(string $name): Action
    {
        return Action::make($name)
            ->label('Judge scores')
            ->icon(Heroicon::OutlinedPresentationChartBar)
            ->color('gray')
            ->visible(static fn (): bool => self::allows())
            ->slideOver()
            ->modalWidth(Width::SevenExtraLarge)
            ->modalIcon(Heroicon::OutlinedPresentationChartBar)
            ->modalDescription(self::isTabulatorPanel()
                ? 'Judges are labelled by handle. Point at a handle to see the full name.'
                : 'Judges are labelled by handle.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    private static function isTabulatorPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === StaffPanel::Tabulator->value;
    }
}
