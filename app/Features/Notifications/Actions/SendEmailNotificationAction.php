<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Accounts\Contracts\RecipientEmails;
use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Support\ChannelPolicy;
use App\Features\Notifications\Support\DeliveryAttempt;
use App\Features\Notifications\Support\NotificationMail;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Mail\Mailer;

final readonly class SendEmailNotificationAction
{
    public const string NOT_CONFIGURED_REASON = 'The mail transport only logs messages.';

    public const string NO_ADDRESS_REASON = 'No recipient has an email address.';

    private const array LOCAL_MAILERS = ['log', 'array'];

    public function __construct(
        private ChannelPolicy $policy,
        private DeliveryAttempt $attempts,
        private RecipientEmails $emails,
        private Mailer $mailer,
        private Repository $config,
    ) {}

    public function execute(PlannedNotification $plan, int $attempt): bool
    {
        $userIds = $plan->audience->userIds;

        if ($userIds === []) {
            return false;
        }

        $channel = NotificationChannel::Email;
        $targets = array_map(static fn (int $userId): DeliveryTarget => new DeliveryTarget('user', $userId), $userIds);

        if (! $this->policy->permits($channel, $plan->isRehearsal)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, ChannelPolicy::REHEARSAL_REASON);

            return false;
        }

        $mailer = $this->config->get('mail.default');

        if (! is_string($mailer) || in_array($mailer, self::LOCAL_MAILERS, true)) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::NOT_CONFIGURED_REASON);

            return false;
        }

        $addresses = $this->emails->forUsers($userIds);

        if ($addresses === []) {
            $this->attempts->skip($plan, $channel, $targets, $attempt, self::NO_ADDRESS_REASON);

            return false;
        }

        $reached = array_map(static fn (int $userId): DeliveryTarget => new DeliveryTarget('user', $userId), array_keys($addresses));

        $this->attempts->track($plan, $channel, $reached, $attempt, function () use ($addresses, $plan): void {
            foreach ($addresses as $address) {
                $this->mailer->to($address)->send(new NotificationMail($plan->message));
            }
        });

        return true;
    }
}
