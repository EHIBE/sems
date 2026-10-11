<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Models\Setting;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\SettingKey;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class AuthorizeSettingUpdateAction
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, SettingKey $key, ?int $editionId): void
    {
        $group = SettingGroup::forKey($key);

        if ($this->gate->forUser($actor)->allows('update', [Setting::class, $group])) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Setting,
            editionId: $editionId,
            reason: 'settings.update refused for '.$key->value,
        ));

        throw ForbiddenException::forSettingUpdate();
    }
}
