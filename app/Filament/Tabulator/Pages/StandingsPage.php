<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RecordTieDecisionAction;
use App\Features\Standings\DTOs\TieDecisionData;
use App\Features\Standings\DTOs\TiedGroupData;
use App\Features\Standings\Enums\StandingView;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\TieDecisionFormData;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Pages\StandingsPageBase;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

final class StandingsPage extends StandingsPageBase
{
    public static function canRecompute(): bool
    {
        return self::allows('recompute');
    }

    public static function canRecordTieDecision(): bool
    {
        return self::allows('recordTieDecision');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->recordTieDecisionAction(),
            $this->recomputeAction(),
            ...parent::getHeaderActions(),
        ];
    }

    private function recordTieDecisionAction(): Action
    {
        return Action::make('recordTieDecision')
            ->label('Record tie decision')
            ->icon(Heroicon::OutlinedScale)
            ->color('warning')
            ->visible(fn (): bool => self::canRecordTieDecision() && $this->officialGroups() !== [])
            ->modalHeading('Record tie decision')
            ->modalDescription('Choose a group of teams that every tie-break rule leaves tied, put them in the order you decide and give the reason. The decision is permanent and is recorded in the audit log.')
            ->modalSubmitActionLabel('Record decision')
            ->schema([
                Select::make('group')
                    ->label('Tied teams')
                    ->options(fn (): array => $this->groupOptions())
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                        $set('order', $this->defaultOrder($state));
                    }),
                Repeater::make('order')
                    ->label('Decided order, best first')
                    ->schema([Hidden::make('team_id')->required()])
                    ->itemLabel(fn (mixed $state): ?string => $this->teamLabel($state))
                    ->reorderable()
                    ->addable(false)
                    ->deletable(false)
                    ->minItems(2)
                    ->required(),
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->minLength(TieDecisionData::MINIMUM_REASON_LENGTH)
                    ->maxLength(TieDecisionData::MAXIMUM_REASON_LENGTH)
                    ->rows(3),
            ])
            ->action(function (array $data, RecordTieDecisionAction $recordTieDecision): void {
                /** @var array<string, mixed> $data */
                abort_if($this->editionId === null, 404);

                try {
                    $recordTieDecision->execute(PanelActor::current(), TieDecisionFormData::from($this->editionId, $data));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->forgetStandings();

                Notification::make()->success()->title('Tie decision recorded')->send();
            });
    }

    private function recomputeAction(): Action
    {
        return Action::make('recompute')
            ->label('Recompute standings')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (): bool => self::canRecompute() && $this->editionId !== null)
            ->requiresConfirmation()
            ->modalDescription('The standings are recomputed from the current results, points tables and tie-break rules. Nothing is stored when none of them changed.')
            ->action(function (RecomputeStandingsAction $recompute): void {
                abort_if($this->editionId === null, 404);

                try {
                    $recompute->execute(PanelActor::current(), $this->editionId);
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                $this->forgetStandings();

                Notification::make()->success()->title('Standings recomputed')->send();
            });
    }

    /**
     * @return list<TiedGroupData>
     */
    private function officialGroups(): array
    {
        return $this->tiedGroupsOf($this->standings(StandingView::Official));
    }

    /**
     * @return array<string, string>
     */
    private function groupOptions(): array
    {
        $options = [];

        foreach ($this->officialGroups() as $group) {
            $options[$group->key()] = $group->label();
        }

        return $options;
    }

    private function teamLabel(mixed $item): ?string
    {
        $teamId = is_array($item) ? ($item['team_id'] ?? null) : null;

        if (! is_int($teamId) && (! is_string($teamId) || ! ctype_digit($teamId))) {
            return null;
        }

        foreach ($this->officialGroups() as $group) {
            if (isset($group->codesById[(int) $teamId])) {
                return $group->codesById[(int) $teamId];
            }
        }

        return null;
    }

    /**
     * @return list<array{team_id: int}>
     */
    private function defaultOrder(mixed $group): array
    {
        $requested = TieDecisionFormData::integers($group);

        foreach ($this->officialGroups() as $candidate) {
            if ($candidate->teamIds === $requested) {
                return array_map(static fn (int $teamId): array => ['team_id' => $teamId], $candidate->teamIds);
            }
        }

        return [];
    }
}
