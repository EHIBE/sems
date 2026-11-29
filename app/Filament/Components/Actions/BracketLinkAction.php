<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Shared\Authorization\Actor;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class BracketLinkAction
{
    private const string FLAG = 'has_bracket';

    public static function make(): Action
    {
        return Action::make('bracket')
            ->label('Bracket')
            ->icon(Heroicon::OutlinedTrophy)
            ->color('gray')
            ->visible(fn (mixed $record): bool => $record instanceof Model && self::isAvailable($record))
            ->url(function (mixed $record, mixed $livewire): ?string {
                if (! $record instanceof Model || ! $livewire instanceof Page) {
                    return null;
                }

                $resource = $livewire::getResource();

                $url = $resource::getUrl('bracket', ['record' => $record]);

                return is_string($url) ? $url : null;
            });
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scope(Builder $query): Builder
    {
        return $query->addSelect([
            self::FLAG => Round::query()
                ->select('id')
                ->whereColumn('rounds.event_id', $query->getModel()->getTable().'.id')
                ->whereNotNull('bracket')
                ->limit(1),
        ]);
    }

    private static function isAvailable(Model $event): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor || ! resolve(RoundAccess::class)->canRead($user->toActorData())) {
            return false;
        }

        $format = $event->getAttribute('competition_format');

        if ($format instanceof CompetitionFormat && $format->isGenerated()) {
            return true;
        }

        if (array_key_exists(self::FLAG, $event->getAttributes())) {
            return $event->getAttribute(self::FLAG) !== null;
        }

        $eventId = $event->getKey();

        return is_int($eventId) && array_any(
            resolve(RoundCatalog::class)->forEvent($eventId),
            static fn (RoundData $round): bool => $round->isGenerated(),
        );
    }
}
