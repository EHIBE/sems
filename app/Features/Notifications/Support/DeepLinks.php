<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\LinkTarget;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class DeepLinks
{
    public function __construct(private UrlGenerator $urls) {}

    public function url(RecipientGroup $group, NotificationType $type, LinkTarget $target): string
    {
        return $this->urls->to($this->path($group, $type, $target));
    }

    private function path(RecipientGroup $group, NotificationType $type, LinkTarget $target): string
    {
        return match ($group) {
            RecipientGroup::Coa => $this->coa($type, $target),
            RecipientGroup::Ssg => $this->ssg($type),
            RecipientGroup::Tvp => $this->tvp($type),
            RecipientGroup::Jpg => '/jpg',
            RecipientGroup::Volunteer, RecipientGroup::AssignedVolunteers => $target->eventId === null ? '/volunteer' : '/volunteer/events/'.$target->eventId,
            RecipientGroup::Judge, RecipientGroup::AssignedJudges => $target->roundId === null ? '/judge' : '/judge/rounds/'.$target->roundId,
        };
    }

    private function coa(NotificationType $type, LinkTarget $target): string
    {
        return match ($type) {
            NotificationType::ResultSubmitted,
            NotificationType::ResultUnderReview,
            NotificationType::ResultApproved,
            NotificationType::ResultCorrected,
            NotificationType::ResultRejected,
            NotificationType::ResultReopened,
            NotificationType::ResultLocked,
            NotificationType::ResultLateEvidence => $target->versionId === null ? '/coa/queue' : '/coa/review/'.$target->versionId,
            NotificationType::ForfeitReported, NotificationType::QueueAgeExceeded => '/coa/queue',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/coa/judging-progress',
            NotificationType::ScheduleChanged => '/coa/events',
            NotificationType::ReleaseCompleted => '/coa/standings',
            NotificationType::HealthAlert => '/coa',
        };
    }

    private function ssg(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::ResultSubmitted,
            NotificationType::ResultUnderReview,
            NotificationType::ResultApproved,
            NotificationType::ResultCorrected,
            NotificationType::ResultRejected,
            NotificationType::ResultReopened,
            NotificationType::ResultLocked,
            NotificationType::ResultLateEvidence,
            NotificationType::ForfeitReported,
            NotificationType::QueueAgeExceeded => '/ssg/result-monitor',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/ssg/judging-progress',
            NotificationType::ScheduleChanged => '/ssg/sessions-calendar',
            NotificationType::ReleaseCompleted => '/ssg/standings',
            NotificationType::HealthAlert => '/ssg',
        };
    }

    private function tvp(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::ResultSubmitted,
            NotificationType::ResultUnderReview,
            NotificationType::ResultApproved,
            NotificationType::ResultCorrected,
            NotificationType::ResultRejected,
            NotificationType::ResultReopened,
            NotificationType::ResultLocked,
            NotificationType::ResultLateEvidence,
            NotificationType::ForfeitReported,
            NotificationType::QueueAgeExceeded => '/tvp/result-feed',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/tvp/judging-progress',
            NotificationType::ScheduleChanged => '/tvp/events',
            NotificationType::ReleaseCompleted => '/tvp/standings',
            NotificationType::HealthAlert => '/tvp',
        };
    }
}
