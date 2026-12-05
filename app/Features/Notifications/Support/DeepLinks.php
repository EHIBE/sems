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
            RecipientGroup::Tabulator => $this->tabulator($type, $target),
            RecipientGroup::Organizer => $this->organizer($type),
            RecipientGroup::Publication => $this->publication($type),
            RecipientGroup::Admin => $type === NotificationType::HelpTicketOpened ? '/admin/help-desk' : '/admin',
            RecipientGroup::Volunteer, RecipientGroup::AssignedVolunteers => $target->eventId === null ? '/volunteer' : '/volunteer/events/'.$target->eventId,
            RecipientGroup::Judge, RecipientGroup::AssignedJudges => $target->roundId === null ? '/judge' : '/judge/rounds/'.$target->roundId,
        };
    }

    private function tabulator(NotificationType $type, LinkTarget $target): string
    {
        return match ($type) {
            NotificationType::ResultSubmitted,
            NotificationType::ResultUnderReview,
            NotificationType::ResultApproved,
            NotificationType::ResultCorrected,
            NotificationType::ResultRejected,
            NotificationType::ResultReopened,
            NotificationType::ResultLocked,
            NotificationType::ResultLateEvidence => $target->versionId === null ? '/tabulator/queue' : '/tabulator/review/'.$target->versionId,
            NotificationType::ForfeitReported, NotificationType::QueueAgeExceeded => '/tabulator/queue',
            NotificationType::DeductionReported => '/tabulator/deduction-reports',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/tabulator/judging-progress',
            NotificationType::ScheduleChanged => '/tabulator/events',
            NotificationType::ReleaseCompleted => '/tabulator/standings',
            NotificationType::HealthAlert, NotificationType::VolunteerAssigned, NotificationType::VolunteerUnassigned => '/tabulator',
            NotificationType::HelpTicketOpened, NotificationType::HelpTicketAnswered => '/tabulator/help-desk',
        };
    }

    private function organizer(NotificationType $type): string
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
            NotificationType::QueueAgeExceeded => '/organizer/result-monitor',
            NotificationType::DeductionReported => '/organizer/deduction-reports',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/organizer/judging-progress',
            NotificationType::ScheduleChanged => '/organizer/sessions-calendar',
            NotificationType::ReleaseCompleted => '/organizer/standings',
            NotificationType::HealthAlert, NotificationType::VolunteerAssigned, NotificationType::VolunteerUnassigned => '/organizer',
            NotificationType::HelpTicketOpened, NotificationType::HelpTicketAnswered => '/organizer/help-desk',
        };
    }

    private function publication(NotificationType $type): string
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
            NotificationType::QueueAgeExceeded => '/publication/result-feed',
            NotificationType::JudgeRoundLocked,
            NotificationType::RoundTabulated,
            NotificationType::TabulationBlocked,
            NotificationType::JudgeUnlocked => '/publication/judging-progress',
            NotificationType::ScheduleChanged => '/publication/events',
            NotificationType::ReleaseCompleted => '/publication/standings',
            NotificationType::DeductionReported, NotificationType::HealthAlert, NotificationType::VolunteerAssigned, NotificationType::VolunteerUnassigned => '/publication',
            NotificationType::HelpTicketOpened, NotificationType::HelpTicketAnswered => '/publication/help-desk',
        };
    }
}
