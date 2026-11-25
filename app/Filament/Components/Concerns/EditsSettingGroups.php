<?php

declare(strict_types=1);

namespace App\Filament\Components\Concerns;

use App\Features\Settings\Actions\ApplySettingChangesAction;
use App\Features\Settings\Actions\AuthorizeSettingUpdateAction;
use App\Features\Settings\Actions\UploadSettingImageAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Settings\SettingType;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * @property-read Schema $form
 */
trait EditsSettingGroups
{
    private const int UPLOADS_PER_MINUTE = 10;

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

    public function mount(SettingsReader $settings, AuthorizeSettingUpdateAction $authorize): void
    {
        if (! static::canAccess()) {
            $this->auditDeniedAccess($authorize);

            abort(403);
        }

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

    public function save(ApplySettingChangesAction $applySettingChanges, UploadSettingImageAction $uploadSettingImage, SettingsReader $settings): void
    {
        $actor = $this->actor();
        $state = $this->form->getState();
        $changes = $this->changesFrom($state, $settings);
        $uploads = $this->uploadsFrom($state);

        if ($changes === [] && $uploads === []) {
            Notification::make()->info()->title('No changes to save')->send();

            return;
        }

        $limiterKey = 'setting-image:'.$actor->id;

        if ($uploads !== [] && RateLimiter::tooManyAttempts($limiterKey, self::UPLOADS_PER_MINUTE)) {
            Notification::make()->danger()->title('Too many uploads')->body('Wait a minute, then save the logo again.')->send();

            return;
        }

        foreach ($uploads as $upload) {
            RateLimiter::hit($limiterKey);
        }

        $saved = 0;

        try {
            foreach ($uploads as [$key, $file]) {
                $uploadSettingImage->execute($actor, $key, (string) $file->get());
                $saved++;
            }

            if ($changes !== []) {
                $applySettingChanges->execute($changes, $actor);
            }
        } catch (ForbiddenException|InvalidSettingValueException|UnsupportedPhotoException|PhotoTooLargeException $exception) {
            Notification::make()->danger()
                ->title($saved === 0 ? 'Settings not saved' : $saved.' of '.count($uploads).' logos saved, nothing else was saved')
                ->body($exception->getMessage())
                ->send();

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
            SettingGroup::Telegram => Heroicon::OutlinedPaperAirplane,
            SettingGroup::BrandingRoles => Heroicon::OutlinedIdentification,
            default => Heroicon::OutlinedSwatch,
        };
    }

    private function field(SettingKey $key): Field
    {
        $name = $this->fieldName($key);
        $hint = 'Default: '.$this->describeDefault($key);

        if ($key->isTelegramChat()) {
            return TextInput::make($name)
                ->label($key->label())
                ->trim()
                ->regex(SettingKey::TELEGRAM_CHAT_PATTERN)
                ->placeholder('-1001234567890')
                ->helperText($hint);
        }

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
            SettingType::String => $key->isBranding()
                ? TextInput::make($name)
                    ->label($key->label())
                    ->required()
                    ->trim()
                    ->maxLength($key->maxLength())
                    ->helperText($hint)
                : Textarea::make($name)
                    ->label($key->label())
                    ->placeholder($key === SettingKey::PrivacyNotice ? 'Write the notice people see before they sign in.' : 'Text shown in the banner.')
                    ->rows(6)
                    ->columnSpanFull()
                    ->maxLength($key->maxLength())
                    ->helperText($hint),
            SettingType::Colour => ColorPicker::make($name)
                ->label($key->label())
                ->required()
                ->regex(UpdateSettingData::COLOUR_PATTERN)
                ->helperText($hint),
            SettingType::Image => FileUpload::make($name)
                ->label($key->label())
                ->image()
                ->acceptedFileTypes(array_keys(PhotoStore::LOGO_TYPES))
                ->maxSize(intdiv(PhotoStore::MAX_BYTES, 1024))
                ->storeFiles(false)
                ->helperText('PNG, JPEG or WebP, at most 1.5 MB. Leave empty to keep the current logo.')
                ->belowContent(function (Branding $branding) use ($key): array {
                    $url = $branding->logoUrlFor($key);

                    return $url === null ? ['No logo uploaded yet.'] : [Image::make($url, 'Current '.lcfirst($key->label()))->imageHeight('4rem')];
                }),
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
            SettingType::String, SettingType::Colour, SettingType::Image => $settings->string($key),
        };
    }

    /**
     * @return array<string, int|bool|string|null>
     */
    private function currentState(SettingsReader $settings): array
    {
        $state = [];

        foreach ($this->keys() as $key) {
            $state[$this->fieldName($key)] = $key->type() === SettingType::Image ? null : $this->currentValue($key, $settings);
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
            if ($key->type() === SettingType::Image) {
                continue;
            }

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
            SettingType::String, SettingType::Colour => is_string($raw) ? $raw : '',
            SettingType::Image => null,
        };
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, array{SettingKey, TemporaryUploadedFile}>
     */
    private function uploadsFrom(array $state): array
    {
        $uploads = [];

        foreach ($this->keys() as $key) {
            $file = $state[$this->fieldName($key)] ?? null;

            if ($key->type() === SettingType::Image && $file instanceof TemporaryUploadedFile) {
                $uploads[] = [$key, $file];
            }
        }

        return $uploads;
    }

    private function auditDeniedAccess(AuthorizeSettingUpdateAction $authorize): void
    {
        $key = static::groups()[0]->keys()[0] ?? null;

        if ($key === null) {
            return;
        }

        try {
            $authorize->execute($this->actor(), $key, null);
        } catch (ForbiddenException) {
            return;
        }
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
