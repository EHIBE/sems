<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\SettingChangeData;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Queries\DatabaseSettingsReader;
use App\Features\Settings\Models\Setting;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingType;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('settings.update')]
final readonly class UpdateSettingAction
{
    public function __construct(
        private AuthorizeSettingUpdateAction $authorize,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private DatabaseSettingsReader $reader,
    ) {}

    public function execute(UpdateSettingData $input, ActorData $actor): SettingChangeData
    {
        $this->authorize->execute($actor, $input->key, $input->editionId);
        $this->assertValid($input);

        try {
            return $this->database->transaction(fn (): SettingChangeData => $this->store($input, $actor));
        } finally {
            $this->reader->flush();
        }
    }

    private function assertValid(UpdateSettingData $input): void
    {
        if ($input->editionId !== null && $input->editionId < 1) {
            throw InvalidSettingValueException::forEdition();
        }

        if (! $this->isValidValue($input->key, $input->value)) {
            throw InvalidSettingValueException::forKey($input->key);
        }
    }

    private function isValidValue(SettingKey $key, int|bool|string $value): bool
    {
        return match ($key->type()) {
            SettingType::Integer => is_int($value) && $value >= 0 && $value <= UpdateSettingData::MAX_INTEGER,
            SettingType::Boolean => is_bool($value),
            SettingType::String => is_string($value)
                && mb_check_encoding($value, 'UTF-8')
                && mb_strlen($value) <= $key->maxLength()
                && (! $key->isTelegramChat() || preg_match(SettingKey::TELEGRAM_CHAT_PATTERN, $value) === 1),
            SettingType::Colour => is_string($value) && preg_match(UpdateSettingData::COLOUR_PATTERN, $value) === 1,
            SettingType::Image => is_string($value) && ($value === '' || preg_match(UpdateSettingData::IMAGE_PATH_PATTERN, $value) === 1),
        };
    }

    private function store(UpdateSettingData $input, ActorData $actor): SettingChangeData
    {
        $setting = Setting::query()
            ->where('edition_scope', $input->editionId ?? 0)
            ->where('key', $input->key->value)
            ->lockForUpdate()
            ->first();

        if ($setting === null) {
            return $this->create($input, $actor);
        }

        return $this->change($setting, $input, $actor);
    }

    private function create(UpdateSettingData $input, ActorData $actor): SettingChangeData
    {
        $setting = Setting::query()->create([
            'edition_id' => $input->editionId,
            'key' => $input->key->value,
            'value' => $input->value,
        ]);

        $this->record($setting, $input, $actor, $input->key->defaultValue());

        return new SettingChangeData($input->key, $input->value, $input->editionId, true);
    }

    private function change(Setting $setting, UpdateSettingData $input, ActorData $actor): SettingChangeData
    {
        $previous = $setting->getAttribute('value');

        if ($previous === $input->value) {
            return new SettingChangeData($input->key, $input->value, $input->editionId, false);
        }

        $setting->update(['value' => $input->value]);
        $this->record($setting, $input, $actor, $previous);

        return new SettingChangeData($input->key, $input->value, $input->editionId, true);
    }

    private function record(Setting $setting, UpdateSettingData $input, ActorData $actor, mixed $before): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::SettingsUpdated,
            actor: $actor,
            subject: AuditSubject::Setting,
            subjectId: $setting->id,
            editionId: $input->editionId,
            before: ['key' => $input->key->value, 'value' => $before],
            after: ['key' => $input->key->value, 'value' => $input->value],
        ));
    }
}
