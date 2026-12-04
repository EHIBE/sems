<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\DTOs\UnsubscribePushData;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\Notifications\Policies\NotificationAbilities;
use App\Features\Notifications\Support\PushAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(NotificationAbilities::UNSUBSCRIBE_PUSH)]
final readonly class UnsubscribePushAction
{
    public function __construct(
        private PushAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, UnsubscribePushData $input): void
    {
        $this->authorizer->authorize($actor, NotificationAbilities::UNSUBSCRIBE_PUSH);

        $this->database->transaction(function () use ($actor, $input): void {
            $subscription = PushSubscription::query()
                ->where('user_id', (int) $actor->id)
                ->where('endpoint_hash', PushSubscription::hashOf($input->endpoint))
                ->first();

            if (! $subscription instanceof PushSubscription) {
                return;
            }

            $subscription->delete();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::PushUnsubscribed,
                actor: $actor,
                subject: AuditSubject::PushSubscription,
                subjectId: $subscription->id,
                after: ['devices' => PushSubscription::query()->where('user_id', (int) $actor->id)->count()],
            ));
        });
    }
}
