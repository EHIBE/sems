<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Editions\Actions\SaveOverallScoringAction;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Exceptions\OverallScoringLockedException;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Support\WeightFormat;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\OverallScoringFormData;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * @property-read Schema $form
 */
final class OverallScoringPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Edition;

    protected static ?int $navigationSort = 15;

    protected static ?string $navigationLabel = 'Overall scoring';

    protected static ?string $title = 'Overall scoring';

    protected static ?string $slug = 'overall-scoring';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    #[Locked]
    public bool $isLocked = false;

    private EditionScoringFacts $facts;

    /**
     * @var array<int, string>|null
     */
    private ?array $categories = null;

    public static function canAccess(): bool
    {
        return self::allows('viewAny');
    }

    public static function canUpdate(): bool
    {
        return self::allows('update');
    }

    public function boot(EditionScoringFacts $facts): void
    {
        $this->facts = $facts;
        $this->categories = null;
    }

    public function mount(CurrentEdition $currentEdition, OverallScoring $overallScoring): void
    {
        abort_unless(self::canAccess(), 403);

        $edition = $currentEdition->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';
        $this->isLocked = $edition instanceof EditionData && $this->facts->hasApprovedResult($edition->id);

        $this->form->fill($this->currentState($overallScoring));
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Locked')
                    ->description(OverallScoringLockedException::MESSAGE)
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->visible(fn (): bool => $this->isLocked)
                    ->schema([
                        Text::make('Published numbers never change silently. Ask '.BrandingLabel::tabulator().' if the method must change.'),
                    ]),
                Section::make('Method')
                    ->description('How the overall standings rank the teams.')
                    ->icon(Heroicon::OutlinedTrophy)
                    ->schema([
                        Radio::make('method')
                            ->label('Overall scoring method')
                            ->options(OverallScoringMethod::class)
                            ->required()
                            ->live(),
                    ]),
                Section::make('Category weights')
                    ->description('Each category carries a share of 100 percent. A category winner earns its full share and every other team earns it in proportion to its points in that category. A category without results yet gives nobody anything.')
                    ->icon(Heroicon::OutlinedChartPie)
                    ->visible(fn (Get $get): bool => $this->isPercentage($get('method')))
                    ->schema([
                        Repeater::make('weights')
                            ->label('Weights')
                            ->columns(2)
                            ->schema([
                                Select::make('category_id')
                                    ->label('Category')
                                    ->placeholder('Choose a category')
                                    ->options(fn (): array => $this->categoryOptions())
                                    ->required()
                                    ->native(false)
                                    ->distinct()
                                    ->columnSpan(1),
                                TextInput::make('weight')
                                    ->label('Weight')
                                    ->placeholder('25.00')
                                    ->suffix('%')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->maxValue(100)
                                    ->step(0.01)
                                    ->live(onBlur: true)
                                    ->columnSpan(1),
                            ])
                            ->addActionLabel('Add category')
                            ->defaultItems(0)
                            ->live(),
                        Text::make(fn (Get $get): string => $this->totalLine($get('weights'))),
                    ]),
            ])
            ->disabled(fn (): bool => $this->isLocked || ! self::canUpdate())
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        if ($this->editionId === null) {
            return $schema->components([
                Section::make('No edition')
                    ->description('The overall scoring method belongs to an edition.')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->schema([
                        Text::make('There is no active or selected edition. Create and activate an edition first.'),
                    ]),
            ]);
        }

        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([$this->saveButton()])
                        ->alignment($this->getFormActionsAlignment())
                        ->key('form-actions'),
                ]),
        ]);
    }

    public function save(SaveOverallScoringAction $saveOverallScoring): void
    {
        abort_if($this->editionId === null, 404);

        try {
            $saveOverallScoring->execute(
                PanelActor::current(),
                OverallScoringFormData::input($this->editionId, $this->form->getState()),
            );
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();

            return;
        }

        Notification::make()->success()->title('Overall scoring saved')->send();
    }

    private function saveButton(): Action
    {
        return Action::make('save')
            ->label('Save overall scoring')
            ->submit('save')
            ->visible(fn (): bool => self::canUpdate() && ! $this->isLocked)
            ->keyBindings(['mod+s']);
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        return $this->categories ??= $this->facts->categories();
    }

    private function isPercentage(mixed $value): bool
    {
        $method = $value instanceof OverallScoringMethod ? $value : (is_string($value) ? OverallScoringMethod::tryFrom($value) : null);

        return $method?->isPercentage() === true;
    }

    private function totalLine(mixed $items): string
    {
        $total = 0;

        foreach (is_array($items) ? $items : [] as $item) {
            $total += is_array($item) ? (WeightFormat::parse($item['weight'] ?? null) ?? 0) : 0;
        }

        return 'Total: '.WeightFormat::toDecimal($total).' of 100.00 percent.';
    }

    /**
     * @return array{method: string, weights: list<array{category_id: string, weight: string}>}
     */
    private function currentState(OverallScoring $overallScoring): array
    {
        if ($this->editionId === null) {
            return ['method' => OverallScoringMethod::Accumulated->value, 'weights' => []];
        }

        $scoring = $overallScoring->forEdition($this->editionId);
        $weights = [];

        foreach ($scoring->weights as $weight) {
            $weights[] = ['category_id' => (string) $weight->categoryId, 'weight' => WeightFormat::toDecimal($weight->weightHundredths)];
        }

        return ['method' => $scoring->method->value, 'weights' => $weights];
    }

    private static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, EditionCategoryWeight::class);
    }
}
