<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Ssg\Pages;

use App\Features\Editions\Actions\SaveTieBreakRulesAction;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\DTOs\SaveTieBreakRulesData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Filament\Support\PanelActor;
use App\Features\Editions\Filament\Support\ProblemNotification;
use App\Features\Editions\Filament\Support\TieBreakRulesFormData;
use App\Features\Editions\Filament\Support\TieRuleLabels;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Support\TieBreakRulesValidator;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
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
final class TieBreakRulesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Edition';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Tie-break rules';

    protected static ?string $title = 'Tie-break rules';

    protected static ?string $slug = 'tie-break-rules';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    private TieBreakParameterOptions $parameterOptions;

    /**
     * @var array<int, string>|null
     */
    private ?array $events = null;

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

    public function boot(TieBreakParameterOptions $parameterOptions): void
    {
        $this->parameterOptions = $parameterOptions;
        $this->events = null;
        $this->categories = null;
    }

    public function mount(CurrentEdition $currentEdition, TieBreakRules $rules): void
    {
        abort_unless(self::canAccess(), 403);

        $edition = $currentEdition->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';

        $this->form->fill($this->currentState($rules));
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('1. Total points. This rule is always first and cannot be moved or removed.'),
                Repeater::make('rules')
                    ->label('When departments are still tied, rank by')
                    ->schema([
                        Select::make('type')
                            ->label('Rule')
                            ->options(TieRuleLabels::options())
                            ->required()
                            ->native(false)
                            ->live(),
                        Select::make('event_id')
                            ->label('Event')
                            ->options(fn (): array => $this->eventOptions())
                            ->visible(fn (Get $get): bool => $this->typeOf($get('type'))?->needsEvent() === true)
                            ->required()
                            ->searchable()
                            ->native(false),
                        Select::make('category_id')
                            ->label('Category')
                            ->options(fn (): array => $this->categoryOptions())
                            ->visible(fn (Get $get): bool => $this->typeOf($get('type'))?->needsCategory() === true)
                            ->required()
                            ->searchable()
                            ->native(false),
                    ])
                    ->itemLabel(fn (array $state): ?string => $this->labelFor($state['type'] ?? null))
                    ->addActionLabel('Add rule')
                    ->reorderable()
                    ->defaultItems(0)
                    ->maxItems(TieBreakRulesValidator::MAX_RULES - 1)
                    ->disabled(fn (): bool => ! self::canUpdate()),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        if ($this->editionId === null) {
            return $schema->components([
                Text::make('There is no active or selected edition. Create and activate an edition first.'),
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

    public function save(SaveTieBreakRulesAction $saveTieBreakRules): void
    {
        abort_if($this->editionId === null, 404);

        try {
            $rules = TieBreakRulesFormData::rules($this->form->getState());

            $saveTieBreakRules->execute(PanelActor::current(), new SaveTieBreakRulesData($this->editionId, $rules));
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();

            return;
        }

        Notification::make()->success()->title('Tie-break rules saved')->send();
    }

    private function saveButton(): Action
    {
        return Action::make('save')
            ->label('Save tie-break rules')
            ->submit('save')
            ->visible(fn (): bool => self::canUpdate())
            ->keyBindings(['mod+s']);
    }

    /**
     * @return array<int, string>
     */
    private function eventOptions(): array
    {
        if ($this->editionId === null) {
            return [];
        }

        return $this->events ??= $this->parameterOptions->events($this->editionId);
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        return $this->categories ??= $this->parameterOptions->categories();
    }

    private function typeOf(mixed $value): ?TieRuleType
    {
        return is_string($value) ? TieRuleType::tryFrom($value) : null;
    }

    private function labelFor(mixed $value): ?string
    {
        $type = $this->typeOf($value);

        return $type instanceof TieRuleType ? TieRuleLabels::label($type) : null;
    }

    /**
     * @return array{rules: array<int, array{type: string, event_id: int|null, category_id: int|null}>}
     */
    private function currentState(TieBreakRules $rules): array
    {
        $items = [];

        foreach ($this->editionId === null ? [] : $rules->forEdition($this->editionId) as $rule) {
            if ($rule->type === TieRuleType::TotalPoints) {
                continue;
            }

            $items[] = [
                'type' => $rule->type->value,
                'event_id' => $rule->parameterEventId,
                'category_id' => $rule->parameterCategoryId,
            ];
        }

        return ['rules' => $items];
    }

    private static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, TieBreakRule::class);
    }
}
