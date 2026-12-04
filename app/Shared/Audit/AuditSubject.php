<?php

declare(strict_types=1);

namespace App\Shared\Audit;

enum AuditSubject: string
{
    case User = 'user';
    case Judge = 'judge';
    case JudgeAssignment = 'judge_assignment';
    case JudgingSetup = 'judging_setup';
    case Edition = 'edition';
    case Event = 'event';
    case EventSession = 'event_session';
    case PointsTable = 'points_table';
    case Round = 'round';
    case ResultVersion = 'result_version';
    case ResultEntry = 'result_entry';
    case ForfeitReport = 'forfeit_report';
    case Setting = 'setting';
    case Team = 'team';
    case LegacyDepartment = 'department';
    case Category = 'category';
    case Venue = 'venue';
    case Standing = 'standing';
    case Deliberation = 'deliberation';
    case Deduction = 'deduction';
    case DeductionReport = 'deduction_report';
    case Addition = 'addition';
    case Award = 'award';
    case AwardWinner = 'award_winner';
    case Release = 'release';
    case StandingsCurtain = 'standings_curtain';
    case CurtainSchedule = 'curtain_schedule';
    case Slide = 'slide';
    case Backup = 'backup';
    case FailedJob = 'failed_job';
    case PublicationStaff = 'publication_staff';
    case EditorialStatus = 'editorial_status';
    case PushSubscription = 'push_subscription';
    case Document = 'document';
    case HelpTicket = 'help_ticket';
}
