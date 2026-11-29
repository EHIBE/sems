<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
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
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
            ]);
        }

        return $schema->components([
            Callout::make('Hidden: '.$curtain->mode->getLabel())
                ->description($this->describe($curtain))
                ->icon(Heroicon::OutlinedEyeSlash)
                ->warning(),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->hideAction(), $this->revealAction()];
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
            ])
            ->action(function (array $data, HideStandingsAction $hide): void {
                $actor = PanelActor::current();
                $this->throttle($actor->id);

                try {
                    $changed = $hide->execute($actor, $this->curtainFrom($data));
                } catch (ProblemException $problemException) {
                    $this->haltWith($problemException);
                }

                Notification::make()->success()
                    ->title($changed ? 'Public standings hidden' : 'No changes to save')
                    ->send();
            });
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
        );
    }

    /**
     * @return array{mode: string, headline: string, message: string|null, reveal_at: string|null}
     */
    private function formValues(): array
    {
        $curtain = $this->curtain($this->edition());

        return [
            'mode' => $curtain->mode->value ?? CurtainMode::Curtain->value,
            'headline' => $curtain->headline ?? CurtainData::DEFAULT_HEADLINE,
            'message' => $curtain?->message,
            'reveal_at' => $curtain?->revealAt?->toDateTimeString(),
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
