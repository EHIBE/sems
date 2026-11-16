<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\SettingChangeData;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\PhotoStore;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Settings\SettingType;
use Illuminate\Database\Connection;
use Throwable;

#[RequiresAbility('settings.update')]
final readonly class UploadSettingImageAction
{
    public const string DIRECTORY = 'branding';

    public function __construct(
        private AuthorizeSettingUpdateAction $authorize,
        private UpdateSettingAction $updateSetting,
        private PhotoStore $images,
        private SettingsReader $settings,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, SettingKey $key, string $bytes): SettingChangeData
    {
        $this->authorize->execute($actor, $key, null);

        if ($key->type() !== SettingType::Image) {
            throw InvalidSettingValueException::forKey($key);
        }

        $previous = $this->settings->string($key);
        $stored = $this->images->store($bytes, self::DIRECTORY);

        try {
            $change = $this->updateSetting->execute(new UpdateSettingData($key, $stored->path), $actor);
        } catch (Throwable $throwable) {
            $this->images->delete($stored->disk, $stored->path);

            throw $throwable;
        }

        if ($previous !== '' && $previous !== $stored->path) {
            $this->database->afterCommit(fn () => $this->images->delete(Branding::DISK, $previous));
        }

        return $change;
    }
}
