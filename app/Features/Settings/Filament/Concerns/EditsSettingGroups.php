<?php

declare(strict_types=1);

namespace App\Features\Settings\Filament\Concerns;

use App\Features\Settings\Actions\ApplySettingChangesAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Settings\SettingType;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * @property-read Schema $form
 */
trait EditsSettingGroups
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @return array<int, SettingGroup>
     */
    abstract protected static function groups(): array;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return array_all(
            static::groups(),
            static fn (SettingGroup $group): bool => Gate::forUser($user)->allows('view', [Setting::class, $group]),
        );
    }

    public function mount(SettingsReader $settings): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill($this->currentState($settings));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->sections())
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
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

    public function save(ApplySettingChangesAction $applySettingChanges, SettingsReader $settings): void
    {
        $actor = $this->actor();
        $changes = $this->changesFrom($this->form->getState(), $settings);

        if ($changes === []) {
            Notification::make()->info()->title('No changes to save')->send();

            return;
        }

        try {
            $applySettingChanges->execute($changes, $actor);
        } catch (ForbiddenException|InvalidSettingValueException $exception) {
            Notification::make()->danger()->title('Settings not saved')->body($exception->getMessage())->send();

            return;
        }

        $this->form->fill($this->currentState($settings));

        Notification::make()->success()->title('Settings saved')->send();
    }

    private function saveButton(): Action
    {
        return Action::make('save')
            ->label('Save settings')
            ->submit('save')
            ->keyBindings(['mod+s']);
    }

    /**
     * @return array<int, Section>
     */
    private function sections(): array
    {
        return array_map(
            fn (SettingGroup $group): Section => Section::make($group->label())
                ->description($group->description())
                ->icon($this->groupIcon($group))
                ->columns(2)
                ->schema($this->fieldsOf($group)),
            static::groups(),
        );
    }

    /**
     * @return array<int, Field>
     */
    private function fieldsOf(SettingGroup $group): array
    {
        $fields = [];
        $unpaired = null;

        foreach ($group->keys() as $key) {
            $field = $this->field($key);

            if ($key->type() === SettingType::String) {
                if ($unpaired instanceof Field) {
                    $unpaired->columnSpanFull();
                }

                $unpaired = null;
                $fields[] = $field;

                continue;
            }

            $unpaired = $unpaired instanceof Field ? null : $field;
            $fields[] = $field;
        }

        if ($unpaired instanceof Field) {
            $unpaired->columnSpanFull();
        }

        return $fields;
    }

    private function groupIcon(SettingGroup $group): Heroicon
    {
        return match ($group) {
            SettingGroup::Thresholds => Heroicon::OutlinedClock,
            SettingGroup::Flags => Heroicon::OutlinedFlag,
            SettingGroup::Privacy => Heroicon::OutlinedShieldCheck,
        };
    }

    private function field(SettingKey $key): Field
    {
        $name = $this->fieldName($key);
        $hint = 'Default: '.$this->describeDefault($key);

        return match ($key->type()) {
            SettingType::Integer => TextInput::make($name)
                ->label($key->label())
                ->integer()
                ->required()
                ->minValue(0)
                ->maxValue(UpdateSettingData::MAX_INTEGER)
                ->placeholder((string) $key->defaultValue())
                ->suffix($key === SettingKey::HealthFailedJobsThreshold ? 'jobs' : 'minutes')
                ->helperText($hint),
            SettingType::Boolean => Toggle::make($name)
                ->label($key->label())
                ->helperText($hint),
            SettingType::String => Textarea::make($name)
                ->label($key->label())
                ->placeholder($key === SettingKey::PrivacyNotice ? 'Write the notice people see before they sign in.' : 'Text shown in the banner.')
                ->rows(6)
                ->columnSpanFull()
                ->maxLength(UpdateSettingData::MAX_STRING_LENGTH)
                ->helperText($hint),
        };
    }

    /**
     * @return array<int, SettingKey>
     */
    private function keys(): array
    {
        return array_merge(...array_map(static fn (SettingGroup $group): array => $group->keys(), static::groups()));
    }

    private function fieldName(SettingKey $key): string
    {
        return str_replace('.', '_', $key->value);
    }

    private function describeDefault(SettingKey $key): string
    {
        $default = $key->defaultValue();

        return match (true) {
            is_bool($default) => $default ? 'on' : 'off',
            $default === '' => 'empty',
            default => (string) $default,
        };
    }

    private function currentValue(SettingKey $key, SettingsReader $settings): int|bool|string
    {
        return match ($key->type()) {
            SettingType::Integer => $settings->integer($key),
            SettingType::Boolean => $settings->boolean($key),
            SettingType::String => $settings->string($key),
        };
    }

    /**
     * @return array<string, int|bool|string>
     */
    private function currentState(SettingsReader $settings): array
    {
        $state = [];

        foreach ($this->keys() as $key) {
            $state[$this->fieldName($key)] = $this->currentValue($key, $settings);
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, UpdateSettingData>
     */
    private function changesFrom(array $state, SettingsReader $settings): array
    {
        $changes = [];

        foreach ($this->keys() as $key) {
            $value = $this->submittedValue($key, $state[$this->fieldName($key)] ?? null);

            if ($value === null || $value === $this->currentValue($key, $settings)) {
                continue;
            }

            $changes[] = new UpdateSettingData($key, $value);
        }

        return $changes;
    }

    private function submittedValue(SettingKey $key, mixed $raw): int|bool|string|null
    {
        return match ($key->type()) {
            SettingType::Integer => is_int($raw) ? $raw : null,
            SettingType::Boolean => is_bool($raw) ? $raw : null,
            SettingType::String => is_string($raw) ? $raw : '',
        };
    }

    private function actor(): ActorData
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            abort(403);
        }

        return $user->toActorData();
    }
}
