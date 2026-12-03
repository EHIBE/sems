<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\Actions\SaveCategoryFilterAction;
use App\Features\PublicRanking\Actions\SaveCurtainScheduleAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\CurtainScheduleData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Concerns\ReleaseWidgetAccess;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Http\RateLimiters;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;
use UnitEnum;

final class PublicStandingsPage extends Page
{
    use HaltsOnProblem;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEyeSlash;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Public standings';

    protected static ?string $title = 'Public standings';

    protected static ?string $slug = 'public-standings';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return ReleaseWidgetAccess::allows('curtain');
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function getSubheading(): string
    {
        return 'Hide the public standings for the final reveal, then reveal them. Releases keep running behind the curtain.';
    }

    public function content(Schema $schema): Schema
    {
        $edition = $this->edition();

        if (! $edition instanceof EditionData) {
            return $schema->components([
                Callout::make('There is no public edition')
                    ->description('The curtain works on the edition the public page shows. Rehearsal editions are never public.')
                    ->warning(),
            ]);
        }

        $curtain = $this->curtain($edition);

        if (! $curtain instanceof CurtainData) {
            return $schema->components([
                Callout::make('The public standings of '.$edition->name.' are shown')
                    ->description('Everyone sees the team lanes, the race chart and the tie notes. Hide them before the final deliberation.')
                    ->icon(Heroicon::OutlinedEye)
                    ->info(),
                $this->scheduleCallout($edition),
                $this->categoryFilterCallout($edition),
            ]);
        }

        return $schema->components([
            Callout::make('Hidden: '.$curtain->mode->getLabel())
                ->description($this->describe($curtain))
                ->icon(Heroicon::OutlinedEyeSlash)
                ->warning(),
            $this->scheduleCallout($edition),
            $this->categoryFilterCallout($edition),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->hideAction(), $this->revealAction(), $this->scheduleAction(), $this->categoryFilterAction()];
    }

    private function categoryFilterAction(): Action
    {
        return Action::make('categoryFilter')
            ->label(fn (): string => $this->isCategoryFilterPublic() ? 'Hide the category filter' : 'Show the category filter')
            ->icon(Heroicon::OutlinedFunnel)
            ->color('gray')
            ->visible(fn (): bool => self::canAccess() && $this->edition() instanceof EditionData)
            ->requiresConfirmation()
            ->modalHeading(fn (): string => $this->isCategoryFilterPublic() ? 'Hide the category filter from the public page' : 'Show the category filter on the public page')
            ->modalDescription(fn (): string => $this->isCategoryFilterPublic()
                ? 'Viewers see the overall standings only. The public page changes within a minute.'
                : 'Viewers can rank the teams by their released points in one category, such as Sports. Nothing shows while the standings are hidden. The public page changes within a minute.')
            ->modalSubmitActionLabel(fn (): string => $this->isCategoryFilterPublic() ? 'Hide the filter' : 'Show the filter')
            ->action(function (SaveCategoryFilterAction $save): void {
                $actor = PanelActor::current();
                $this->throttle($actor->id);
                $isShown = ! $this->isCategoryFilterPublic();

                try {
                    $changed = $save->execute($actor, $isShown);
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                unset($this->cachedSchemas['content']);

                Notification::make()->success()
                    ->title(match (true) {
                        ! $changed => 'No changes to save',
                        $isShown => 'Category filter shown on the public page',
                        default => 'Category filter hidden from the public page',
                    })
                    ->send();
            });
    }

    private function categoryFilterCallout(EditionData $edition): Callout
    {
        if (! $this->isCategoryFilterPublic($edition)) {
            return Callout::make('The category filter is off')
                ->description('The public page shows the overall standings only. Use Show the category filter to let viewers rank the teams in one category.')
                ->icon(Heroicon::OutlinedFunnel)
                ->color('gray');
        }

        return Callout::make('The category filter is on')
            ->description('Viewers can rank the teams by their released points in one category. It is not shown while the standings are hidden.')
            ->icon(Heroicon::OutlinedFunnel)
            ->info();
    }

    private function isCategoryFilterPublic(?EditionData $edition = null): bool
    {
        $edition ??= $this->edition();

        return $edition instanceof EditionData && resolve(SettingsReader::class)->boolean(SettingKey::PublicCategoryFilter, $edition->id);
    }

    private function hideAction(): Action
    {
        return Action::make('hide')
            ->label(fn (): string => $this->isHidden() ? 'Edit curtain' : 'Hide standings')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->visible(fn (): bool => self::canAccess() && $this->edition() instanceof EditionData)
            ->modalHeading(fn (): string => $this->isHidden() ? 'Edit the curtain' : 'Hide the public standings')
            ->modalDescription('The public page, TV mode and the standings feed change within a minute. Latest results stay visible.')
            ->modalSubmitActionLabel(fn (): string => $this->isHidden() ? 'Save curtain' : 'Hide standings')
            ->fillForm(fn (): array => $this->formValues())
            ->schema([
                Radio::make('mode')
                    ->label('What the public sees')
                    ->options(CurtainMode::class)
                    ->required(),
                TextInput::make('headline')
                    ->label('Headline')
                    ->required()
                    ->trim()
                    ->minLength(CurtainData::HEADLINE_MIN_LENGTH)
                    ->maxLength(CurtainData::HEADLINE_MAX_LENGTH),
                Textarea::make('message')
                    ->label('Message')
                    ->helperText('Optional. Plain text, line breaks are kept.')
                    ->maxLength(CurtainData::MESSAGE_MAX_LENGTH)
                    ->rows(4),
                DateTimePicker::make('reveal_at')
                    ->label('Reveal automatically at')
                    ->helperText('Optional. Manila time. Leave empty to reveal by hand.')
                    ->timezone(fn (PublicSnapshotSettings $settings): string => $settings->timezone)
                    ->seconds(false),
                $this->followUrlField(),
            ])
            ->action(function (array $data, HideStandingsAction $hide): void {
                $actor = PanelActor::current();
                $this->throttle($actor->id);

                try {
                    $changed = $hide->execute($actor, $this->curtainFrom($data));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                unset($this->cachedSchemas['content']);

                Notification::make()->success()
                    ->title($changed ? 'Public standings hidden' : 'No changes to save')
                    ->send();
            });
    }

    private function scheduleAction(): Action
    {
        return Action::make('schedule')
            ->label('Schedule the curtain')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (): bool => self::canAccess() && $this->edition() instanceof EditionData)
            ->modalHeading('Hide the standings at the end of each day')
            ->modalDescription('The system hides the public standings once a day with this curtain, after the last scored event of the day is final or at the time you set, whichever comes first. It never hides twice in a day or over a curtain that is already up, and only you reveal.')
            ->modalSubmitActionLabel('Save schedule')
            ->fillForm(fn (): array => $this->scheduleValues())
            ->schema([
                Toggle::make('hide_after_last_event')
                    ->label('Hide after the last scored event of the day is final'),
                TimePicker::make('hide_at')
                    ->label('Or hide every day at')
                    ->helperText('Optional. Manila time.')
                    ->seconds(false)
                    ->format('H:i'),
                Radio::make('mode')
                    ->label('What the public sees')
                    ->options(CurtainMode::class)
                    ->required(),
                TextInput::make('headline')
                    ->label('Headline')
                    ->required()
                    ->trim()
                    ->minLength(CurtainData::HEADLINE_MIN_LENGTH)
                    ->maxLength(CurtainData::HEADLINE_MAX_LENGTH),
                Textarea::make('message')
                    ->label('Message')
                    ->helperText('Optional. Plain text, line breaks are kept.')
                    ->maxLength(CurtainData::MESSAGE_MAX_LENGTH)
                    ->rows(3),
                $this->followUrlField(),
            ])
            ->action(function (array $data, SaveCurtainScheduleAction $save): void {
                $actor = PanelActor::current();
                $this->throttle($actor->id);
                $hideAt = FormValues::text($data['hide_at'] ?? null);

                try {
                    $changed = $save->execute($actor, new CurtainScheduleData(
                        ($data['hide_after_last_event'] ?? false) === true,
                        $hideAt === '' ? null : substr($hideAt, 0, 5),
                        $this->curtainFrom([...$data, 'reveal_at' => null]),
                    ));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                unset($this->cachedSchemas['content']);

                Notification::make()->success()
                    ->title($changed ? 'Curtain schedule saved' : 'No changes to save')
                    ->send();
            });
    }

    private function followUrlField(): TextInput
    {
        return TextInput::make('follow_url')
            ->label('Link to the official results')
            ->helperText('Optional. The Voice Publication page on Facebook: an https link to facebook.com or fb.me. The curtain shows it as "See the official results".')
            ->url()
            ->maxLength(CurtainData::FOLLOW_URL_MAX_LENGTH)
            ->placeholder('https://www.facebook.com/');
    }

    private function scheduleCallout(EditionData $edition): Callout
    {
        $schedule = resolve(StandingsCurtainQuery::class)->scheduleFor($edition->id);

        if (! $schedule instanceof CurtainScheduleData || ! $schedule->isOn()) {
            return Callout::make('No end-of-day curtain is scheduled')
                ->description('Use Schedule the curtain to hide the standings automatically at the end of each event day.')
                ->icon(Heroicon::OutlinedClock)
                ->color('gray');
        }

        $triggers = array_filter([
            $schedule->hideAfterLastEvent ? 'after the last scored event of the day is final' : null,
            $schedule->hideAt === null ? null : 'at '.$schedule->hideAt.' Manila time',
        ]);

        return Callout::make('End-of-day curtain scheduled')
            ->description('Hides once a day '.implode(' or ', $triggers).', with the headline "'.$schedule->curtain->headline.'".')
            ->icon(Heroicon::OutlinedClock)
            ->info();
    }

    /**
     * @return array{hide_after_last_event: bool, hide_at: string|null, mode: string, headline: string, message: string|null, follow_url: string|null}
     */
    private function scheduleValues(): array
    {
        $edition = $this->edition();
        $schedule = $edition instanceof EditionData ? resolve(StandingsCurtainQuery::class)->scheduleFor($edition->id) : null;

        return [
            'hide_after_last_event' => $schedule->hideAfterLastEvent ?? false,
            'hide_at' => $schedule?->hideAt,
            'mode' => $schedule->curtain->mode->value ?? CurtainMode::Curtain->value,
            'headline' => $schedule->curtain->headline ?? CurtainData::DEFAULT_HEADLINE,
            'message' => $schedule?->curtain->message,
            'follow_url' => $schedule?->curtain->followUrl,
        ];
    }

    private function revealAction(): Action
    {
        return Action::make('reveal')
            ->label('Reveal now')
            ->icon(Heroicon::OutlinedEye)
            ->color('success')
            ->visible(fn (): bool => self::canAccess() && $this->isHidden())
            ->requiresConfirmation()
            ->modalHeading(fn (): string => 'Reveal the standings of '.($this->edition()->name ?? 'the edition'))
            ->modalDescription(fn (): string => 'Now hidden in '.($this->curtain($this->edition())?->mode->getLabel() ?? CurtainMode::Curtain->getLabel()).' mode. Everyone sees the full current standings within a minute.')
            ->modalSubmitActionLabel('Reveal now')
            ->action(function (RevealStandingsAction $reveal): void {
                $actor = PanelActor::current();
                $this->throttle($actor->id);

                try {
                    $reveal->execute($actor);
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                unset($this->cachedSchemas['content']);

                Notification::make()->success()->title('Public standings revealed')->send();
            });
    }

    private function throttle(?int $actorId): void
    {
        $key = RateLimiters::STANDINGS_CURTAIN.':'.$actorId;

        if (RateLimiter::tooManyAttempts($key, RateLimiters::STANDINGS_CURTAIN_PER_MINUTE)) {
            Notification::make()->danger()->title('Too many changes')->body('Wait a minute, then try again.')->send();

            throw new Halt;
        }

        RateLimiter::hit($key);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function curtainFrom(array $data): CurtainData
    {
        $mode = $data['mode'] ?? null;
        $mode = $mode instanceof CurtainMode ? $mode : CurtainMode::tryFrom(FormValues::text($mode));

        if (! $mode instanceof CurtainMode) {
            $this->haltWith(InvalidCurtainException::mode());
        }

        $revealAt = FormValues::text($data['reveal_at'] ?? null);

        return CurtainData::fromInput(
            $mode,
            FormValues::text($data['headline'] ?? null),
            FormValues::text($data['message'] ?? null),
            $revealAt === '' ? null : CarbonImmutable::parse($revealAt),
            FormValues::text($data['follow_url'] ?? null),
        );
    }

    /**
     * @return array{mode: string, headline: string, message: string|null, reveal_at: string|null, follow_url: string|null}
     */
    private function formValues(): array
    {
        $curtain = $this->curtain($this->edition());

        return [
            'mode' => $curtain->mode->value ?? CurtainMode::Curtain->value,
            'headline' => $curtain->headline ?? CurtainData::DEFAULT_HEADLINE,
            'message' => $curtain?->message,
            'reveal_at' => $curtain?->revealAt?->toDateTimeString(),
            'follow_url' => $curtain instanceof CurtainData ? $curtain->followUrl : $this->scheduleValues()['follow_url'],
        ];
    }

    private function describe(CurtainData $curtain): string
    {
        $reveal = $curtain->revealAt instanceof CarbonImmutable
            ? 'Reveals automatically at '.$curtain->revealAt->setTimezone(resolve(PublicSnapshotSettings::class)->timezone)->format('j M Y, H:i').' Manila time.'
            : 'Reveals when you press Reveal now.';

        return '"'.$curtain->headline.'". '.$reveal;
    }

    private function isHidden(): bool
    {
        return $this->curtain($this->edition()) instanceof CurtainData;
    }

    private function edition(): ?EditionData
    {
        return resolve(StandingsCurtainQuery::class)->publicEdition();
    }

    private function curtain(?EditionData $edition): ?CurtainData
    {
        return $edition instanceof EditionData ? resolve(StandingsCurtainQuery::class)->forEdition($edition->id) : null;
    }
}
