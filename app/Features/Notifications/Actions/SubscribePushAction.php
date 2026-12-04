<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\DTOs\PushSubscriptionData;
use App\Features\Notifications\DTOs\SubscribePushData;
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

#[RequiresAbility(NotificationAbilities::SUBSCRIBE_PUSH)]
final readonly class SubscribePushAction
{
    public const int MAX_DEVICES = 10;

    public function __construct(
        private PushAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, SubscribePushData $input): PushSubscriptionData
    {
        $this->authorizer->authorize($actor, NotificationAbilities::SUBSCRIBE_PUSH);

        return $this->database->transaction(fn (): PushSubscriptionData => $this->subscribe($actor, (int) $actor->id, $input));
    }

    private function subscribe(ActorData $actor, int $userId, SubscribePushData $input): PushSubscriptionData
    {
        $hash = PushSubscription::hashOf($input->endpoint);
        $existing = PushSubscription::query()->where('user_id', $userId)->where('endpoint_hash', $hash)->first();

        if ($existing instanceof PushSubscription) {
            $existing->fill(['p256dh' => $input->p256dh, 'auth' => $input->auth])->save();

            return new PushSubscriptionData($existing->id, false);
        }

        PushSubscription::query()->where('endpoint_hash', $hash)->delete();
        $this->makeRoom($userId);

        $subscription = new PushSubscription;
        $subscription->fill([
            'user_id' => $userId,
            'endpoint' => $input->endpoint,
            'endpoint_hash' => $hash,
            'p256dh' => $input->p256dh,
            'auth' => $input->auth,
        ]);
        $subscription->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::PushSubscribed,
            actor: $actor,
            subject: AuditSubject::PushSubscription,
            subjectId: $subscription->id,
            after: ['devices' => PushSubscription::query()->where('user_id', $userId)->count()],
        ));

        return new PushSubscriptionData($subscription->id, true);
    }

    private function makeRoom(int $userId): void
    {
        $excess = PushSubscription::query()->where('user_id', $userId)->count() - (self::MAX_DEVICES - 1);

        if ($excess <= 0) {
            return;
        }

        $oldest = PushSubscription::query()->where('user_id', $userId)->orderBy('id')->limit($excess)->pluck('id')->all();

        PushSubscription::query()->whereIn('id', $oldest)->delete();
    }
}
