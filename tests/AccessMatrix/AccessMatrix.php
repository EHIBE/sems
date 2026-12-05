<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Models\Slide;
use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Models\HelpTicket;
use App\Features\Settings\Models\Setting;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Verification\Models\Decision;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Auth\AuthManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route as RouteFacade;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

final class AccessMatrix
{
    public const array ACTORS = ['super_admin', 'admin', 'organizer', 'tabulator', 'publication', 'volunteer', 'judge', 'guest'];

    /**
     * @return array<int, string>
     */
    public static function openRoutes(): array
    {
        return [];
    }

    /**
     * @return array<int, MatrixRow>
     */
    public static function rows(): array
    {
        return [
            MatrixRow::ability(
                'publication.staff.manage',
                ['publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', PublicationStaff::class),
            ),
            MatrixRow::ability(
                'publication.coverage.manage',
                ['publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', CoverageAssignment::class),
            ),
            MatrixRow::ability(
                'directory.manage',
                ['admin', 'organizer'],
                fn (User $actor): bool => resolve(DirectoryAccess::class)->canManage($actor->toActorData()),
            ),
            MatrixRow::ability(
                'settings.update',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Privacy]),
            ),
            MatrixRow::ability(
                'settings.update.thresholds',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Thresholds]),
            ),
            MatrixRow::ability(
                'settings.update.flags',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Flags]),
            ),
            MatrixRow::ability(
                'settings.update.branding',
                ['super_admin'],
                fn (User $actor): bool => array_any(SettingGroup::branding(), fn (SettingGroup $group): bool => Gate::forUser($actor)->allows('update', [Setting::class, $group]) || Gate::forUser($actor)->allows('view', [Setting::class, $group])),
            ),
            MatrixRow::ability(
                'accounts.grant_super_admin',
                ['super_admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('grantSuperAdmin', User::class),
            ),
            MatrixRow::ability(
                'accounts.impersonate',
                ['super_admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('impersonate', User::factory()->tabulator()->create()),
            ),
            MatrixRow::ability(
                'audit.view',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', AuditLogEntry::class),
            ),
            MatrixRow::ability(
                'audit.view_scoped',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewScoped', AuditLogEntry::class),
            ),
            MatrixRow::ability(
                'audit.view_scoped.account_rows',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewScoped', new AuditLogEntry(['subject_type' => AuditSubject::User])),
            ),
            MatrixRow::ability(
                'audit.view_scoped.organizer_rows',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewScoped', [new AuditLogEntry(['actor_type' => ActorKind::User, 'action' => AuditAction::EventUpdated, 'subject_type' => AuditSubject::Event]), Role::Organizer]),
            ),
            MatrixRow::ability(
                'audit.view_scoped.tabulator_rows',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewScoped', [new AuditLogEntry(['actor_type' => ActorKind::User, 'action' => AuditAction::EventUpdated, 'subject_type' => AuditSubject::Event]), Role::Tabulator]),
            ),
            MatrixRow::ability(
                'audit.view.volunteer_rows',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', [new AuditLogEntry(['actor_type' => ActorKind::User]), Role::Volunteer]),
            ),
            MatrixRow::ability(
                'audit.view.judge_rows',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', [new AuditLogEntry(['actor_type' => ActorKind::Judge]), null]),
            ),
            MatrixRow::ability(
                'audit.view.organizer_rows',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', [new AuditLogEntry(['actor_type' => ActorKind::User]), Role::Organizer]),
            ),
            MatrixRow::ability(
                'audit.view.system_rows',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', [new AuditLogEntry(['actor_type' => ActorKind::System]), null]),
            ),
            MatrixRow::ability(
                'audit.modify',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', AuditLogEntry::class) || Gate::forUser($actor)->allows('delete', AuditLogEntry::class),
            ),
            MatrixRow::ability(
                'accounts.create_staff',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('createStaff', User::class),
            ),
            MatrixRow::ability(
                'accounts.manage_volunteer',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('createVolunteer', User::class),
            ),
            MatrixRow::ability(
                'accounts.deactivate',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('deactivate', User::factory()->volunteer()->create()),
            ),
            MatrixRow::ability(
                'accounts.deactivate.staff',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('deactivate', User::factory()->tabulator()->create()),
            ),
            MatrixRow::ability(
                'accounts.reset_password',
                ['admin', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('resetPassword', User::factory()->volunteer()->create()),
            ),
            MatrixRow::ability(
                'accounts.reset_password.staff',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('resetPassword', User::factory()->tabulator()->create()),
            ),
            MatrixRow::ability(
                'accounts.change_password',
                ['admin', 'organizer', 'tabulator', 'publication', 'volunteer'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('changePassword', $actor),
            ),
            MatrixRow::ability(
                'accounts.change_password.other',
                [],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('changePassword', User::factory()->volunteer()->create()),
            ),
            MatrixRow::ability(
                'editions.manage',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', Edition::class),
            ),
            MatrixRow::ability(
                'editions.tie_break.manage',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', TieBreakRule::class),
            ),
            MatrixRow::ability(
                'editions.overall_scoring.manage',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', EditionCategoryWeight::class),
            ),
            MatrixRow::ability(
                'events.save',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', Event::class),
            ),
            MatrixRow::ability(
                'events.delete',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('delete', Event::class),
            ),
            MatrixRow::ability(
                'events.sessions.save',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', EventSession::class),
            ),
            MatrixRow::ability(
                'events.sessions.reschedule',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', EventSession::class),
            ),
            MatrixRow::ability(
                'events.sessions.delete',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('delete', EventSession::class),
            ),
            MatrixRow::ability(
                'events.entries.save',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', EventEntry::class),
            ),
            MatrixRow::ability(
                'events.points_table.save',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', PointsTableRow::class),
            ),
            MatrixRow::ability(
                'events.assignments.save',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', VolunteerAssignment::class),
            ),
            MatrixRow::ability(
                'events.assignments.view_own',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewOwn', VolunteerAssignment::class),
            ),
            MatrixRow::ability(
                'events.official_version.set',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('setOfficialVersion', Event::class),
            ),
            MatrixRow::ability(
                'events.lock.mark',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('markLocked', Event::class),
            ),
            MatrixRow::ability(
                'scoring.manage_rounds',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', Round::class),
            ),
            MatrixRow::ability(
                'scoring.delete_rounds',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('deleteAny', Round::class),
            ),
            MatrixRow::ability(
                'scoring.add_tiebreaker_round',
                ['tabulator'],
                fn (User $actor): bool => resolve(RoundAccess::class)->canAddTiebreaker($actor->toActorData()),
            ),
            MatrixRow::ability(
                'scoring.settle_league_tie',
                ['tabulator'],
                fn (User $actor): bool => resolve(RoundAccess::class)->canSettleLeagueTie($actor->toActorData()),
            ),
            MatrixRow::ability(
                'scoring.set_official_round_version',
                ['tabulator'],
                fn (User $actor): bool => resolve(RoundAccess::class)->canSetOfficialVersion($actor->toActorData()),
            ),
            MatrixRow::ability(
                'submissions.submit',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('submit', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.edit',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('edit', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.transition',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('transition', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.revise',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('revise', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.mark_published',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('markPublished', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.attach_photo',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('attach', Attachment::class),
            ),
            MatrixRow::ability(
                'submissions.enter_segment_scores',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('enterSegmentScores', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.report_forfeit',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('report', ForfeitReport::class),
            ),
            MatrixRow::ability(
                'submissions.attach_forfeit_photo',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('attach', ForfeitReport::class),
            ),
            MatrixRow::ability(
                'submissions.resolve_forfeit',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('resolve', ForfeitReport::class),
            ),
            MatrixRow::ability(
                'submissions.prune_idempotency_keys',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('prune', IdempotencyKey::class),
            ),
            MatrixRow::ability(
                'submissions.view_own_results',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewOwn', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.view_event',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewEvent', ResultVersion::class),
            ),
            MatrixRow::ability(
                'submissions.view_attachment',
                ['admin', 'organizer', 'tabulator', 'publication', 'volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', Attachment::class),
            ),
            MatrixRow::ability(
                'standings.recompute',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('recompute', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.decide_tie',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('recordTieDecision', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.deliberate',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('deliberate', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.award',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('award', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.manage_awards',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('manageAwards', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.assign_award_winner',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('assignAwardWinner', StandingSnapshot::class),
            ),
            MatrixRow::ability(
                'standings.report_deduction',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', DeductionReport::class),
            ),
            MatrixRow::ability(
                'standings.view_deduction_reports',
                ['admin', 'organizer', 'tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', DeductionReport::class),
            ),
            MatrixRow::ability(
                'standings.view',
                ['admin', 'organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', StandingSnapshot::class),
            ),
            MatrixRow::route(
                'api.volunteer.results.index',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.index'),
            ),
            MatrixRow::route(
                'api.volunteer.events.show',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.events.show'),
            ),
            MatrixRow::route(
                'api.attachments.show',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.attachments.show'),
            ),
            MatrixRow::route(
                'api.volunteer.results.update',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.update'),
            ),
            MatrixRow::route(
                'api.volunteer.results.store',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.store'),
            ),
            MatrixRow::route(
                'api.volunteer.results.attachments.store',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.attachments.store'),
            ),
            MatrixRow::route(
                'api.volunteer.forfeit-reports.store',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.forfeit-reports.store'),
            ),
            MatrixRow::route(
                'api.volunteer.forfeit-reports.attachments.store',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.forfeit-reports.attachments.store'),
            ),
            MatrixRow::route(
                'staff.attachments.show',
                ['admin', 'organizer', 'tabulator', 'publication', 'volunteer'],
                fn (User $actor): bool => self::staffAllows($actor, 'staff.attachments.show'),
            ),
            MatrixRow::route(
                'staff.evidence-photos.show',
                ['admin', 'organizer', 'tabulator'],
                fn (User $actor): bool => self::staffAllows($actor, 'staff.evidence-photos.show'),
            ),
            MatrixRow::ability(
                'verification.open',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('open', Decision::class),
            ),
            MatrixRow::ability(
                'verification.release',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('release', Decision::class),
            ),
            MatrixRow::ability(
                'verification.approve',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('approve', Decision::class),
            ),
            MatrixRow::ability(
                'verification.correct',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('correct', Decision::class),
            ),
            MatrixRow::ability(
                'verification.reject',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('reject', Decision::class),
            ),
            MatrixRow::ability(
                'verification.lock',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('lock', Decision::class),
            ),
            MatrixRow::ability(
                'verification.reopen',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('reopen', Decision::class),
            ),
            MatrixRow::ability(
                'verification.open_tiebreaker',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('openTiebreaker', Decision::class),
            ),
            MatrixRow::ability(
                'verification.discard',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('discard', Decision::class),
            ),
            MatrixRow::ability(
                'verification.waive_photos',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('waivePhotos', Decision::class),
            ),
            MatrixRow::ability(
                'verification.note',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('note', Decision::class),
            ),
            MatrixRow::ability(
                'verification.expire_claims',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('expireClaims', Decision::class),
            ),
            MatrixRow::ability(
                'verification.record_superseded',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('recordSuperseded', Decision::class),
            ),
            MatrixRow::ability(
                'verification.check_queue_age',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('checkQueueAge', Decision::class),
            ),
            MatrixRow::ability(
                'verification.review',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('review', Decision::class),
            ),
            MatrixRow::ability(
                'verification.view',
                ['admin', 'organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', Decision::class),
            ),
            MatrixRow::ability(
                'judging.manage_setup',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('manageSetup', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.request_unlock',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('requestUnlock', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.unlock',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('unlock', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.enter_scores',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('enterScores', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.answer_request',
                ['tabulator'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('answerRequest', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.reset_tools',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('resetTools', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.score',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('score', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.tabulate',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('tabulate', JudgingSetup::class),
            ),
            MatrixRow::ability(
                'judging.create_setup',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('createSetup', JudgingSetup::class),
            ),
            MatrixRow::route(
                'api.judge.assignments',
                [],
                fn (User $actor): bool => self::apiAllows($actor, 'api.judge.assignments'),
            ),
            MatrixRow::route(
                'api.judge.rounds.show',
                [],
                fn (User $actor): bool => self::apiAllows($actor, 'api.judge.rounds.show'),
            ),
            MatrixRow::route(
                'api.judge.rounds.my-scores',
                [],
                fn (User $actor): bool => self::apiAllows($actor, 'api.judge.rounds.my-scores'),
            ),
            MatrixRow::route(
                'api.judge.rounds.scores.update',
                [],
                fn (User $actor): bool => self::apiAllows($actor, 'api.judge.rounds.scores.update'),
            ),
            MatrixRow::route(
                'api.judge.rounds.lock',
                [],
                fn (User $actor): bool => self::apiAllows($actor, 'api.judge.rounds.lock'),
            ),
            MatrixRow::ability(
                'health.view',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('view', HealthCardData::class),
            ),
            MatrixRow::ability(
                'health.retry_job',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('retryJob', HealthCardData::class),
            ),
            MatrixRow::ability(
                'health.trigger_backup',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('triggerBackup', HealthCardData::class),
            ),
            MatrixRow::ability(
                'health.run_scheduled',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('runScheduled', HealthCardData::class),
            ),
            MatrixRow::ability(
                'publicranking.release',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('release', PublishedSnapshot::class),
            ),
            MatrixRow::ability(
                'publicranking.curtain',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('curtain', PublishedSnapshot::class),
            ),
            MatrixRow::ability(
                'publicranking.reveal',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('reveal', PublishedSnapshot::class),
            ),
            MatrixRow::ability(
                'publicranking.manage_slides',
                ['organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('manage', Slide::class),
            ),
            MatrixRow::ability(
                'documents.view',
                ['admin', 'organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', Document::class),
            ),
            MatrixRow::route(
                'staff.documents.show',
                ['admin', 'organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => self::staffAllows($actor, 'staff.documents.show'),
            ),
            MatrixRow::ability(
                'documents.upload',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('upload', Document::class),
            ),
            MatrixRow::ability(
                'documents.update',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', Document::class),
            ),
            MatrixRow::ability(
                'documents.delete',
                ['admin', 'organizer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('delete', Document::class),
            ),
            MatrixRow::ability(
                'helpdesk.view',
                ['admin', 'organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', HelpTicket::class),
            ),
            MatrixRow::ability(
                'helpdesk.open',
                ['organizer', 'tabulator', 'publication'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('create', HelpTicket::class),
            ),
            MatrixRow::ability(
                'helpdesk.reply',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('reply', HelpTicket::class),
            ),
            MatrixRow::ability(
                'helpdesk.close',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('close', HelpTicket::class),
            ),
            MatrixRow::ability(
                'notifications.log.view',
                ['admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', NotificationLogEntry::class),
            ),
            MatrixRow::ability(
                'notifications.log.modify',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', NotificationLogEntry::class) || Gate::forUser($actor)->allows('delete', NotificationLogEntry::class),
            ),
            MatrixRow::ability(
                'notifications.push.subscribe',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('manage', PushSubscription::class),
            ),
            MatrixRow::ability(
                'notifications.push.unsubscribe',
                ['volunteer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('manage', PushSubscription::class),
            ),
            MatrixRow::route(
                'api.volunteer.push-key.show',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.push-key.show'),
            ),
            MatrixRow::route(
                'api.volunteer.push-subscriptions.store',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.push-subscriptions.store'),
            ),
            MatrixRow::route(
                'api.volunteer.push-subscriptions.destroy',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.push-subscriptions.destroy'),
            ),
            MatrixRow::route(
                'api.volunteer.assignments',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.assignments'),
            ),
            MatrixRow::route(
                'api.auth.logout',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.auth.logout'),
            ),
            MatrixRow::route(
                'api.me',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.me'),
            ),
            MatrixRow::route(
                'api.me.password',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'api.me.password'),
            ),
            ...self::reportRows(),
        ];
    }

    /**
     * @return list<MatrixRow>
     */
    private static function reportRows(): array
    {
        $allowed = [
            'standings' => ['organizer', 'tabulator', 'publication'],
            'day-points' => ['organizer', 'tabulator', 'publication'],
            'result-feed' => ['organizer', 'tabulator', 'publication'],
            'consolidation-board' => ['organizer', 'tabulator'],
            'judging-progress' => ['organizer', 'tabulator'],
            'result-sheet' => ['organizer', 'tabulator'],
            'events' => ['organizer', 'tabulator'],
            'schedule' => ['organizer', 'tabulator'],
            'rounds' => ['organizer', 'tabulator'],
            'teams' => ['organizer', 'tabulator'],
            'categories' => ['organizer', 'tabulator'],
            'venues' => ['organizer', 'tabulator'],
            'audit-log' => ['tabulator'],
        ];

        $rows = [MatrixRow::ability(
            'reports.export',
            ['organizer', 'tabulator', 'publication'],
            fn (User $actor): bool => array_any(ReportKind::cases(), static fn (ReportKind $kind): bool => Gate::forUser($actor)->allows('export', [ReportTable::class, $kind])),
        )];

        foreach ($allowed as $kind => $roles) {
            $rows[] = MatrixRow::ability(
                'reports.export.'.$kind,
                $roles,
                fn (User $actor): bool => Gate::forUser($actor)->allows('export', [ReportTable::class, ReportKind::from($kind)]),
            );
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return self::keys('ability');
    }

    /**
     * @return array<int, string>
     */
    public static function routes(): array
    {
        return self::keys('route');
    }

    public static function routeUrl(string $routeName): string
    {
        $route = RouteFacade::getRoutes()->getByName($routeName);

        $parameters = [];

        foreach ($route?->parameterNames() ?? [] as $name) {
            if (is_string($name)) {
                $parameters[$name] = 1;
            }
        }

        return route($routeName, $parameters);
    }

    public static function routeMethod(string $routeName): string
    {
        $route = RouteFacade::getRoutes()->getByName($routeName);

        return $route === null ? 'GET' : $route->methods()[0];
    }

    public static function apiAllows(User $actor, string $routeName): bool
    {
        resolve(AuthManager::class)->forgetGuards();

        $login = postJson(route('api.auth.volunteer.login'), ['username' => $actor->username, 'password' => 'password']);
        $token = $login->json('token');

        if (! is_string($token)) {
            return false;
        }

        resolve(AuthManager::class)->forgetGuards();

        $response = withToken($token)->json(self::routeMethod($routeName), self::routeUrl($routeName), []);

        return ! in_array($response->status(), [401, 403], true);
    }

    public static function staffAllows(User $actor, string $routeName): bool
    {
        resolve(AuthManager::class)->forgetGuards();

        $response = actingAs($actor)->get(self::routeUrl($routeName));

        return ! in_array($response->status(), [401, 403], true);
    }

    /**
     * @return array<int, string>
     */
    private static function keys(string $kind): array
    {
        $keys = [];

        foreach (self::rows() as $row) {
            if ($row->kind === $kind) {
                $keys[] = $row->key;
            }
        }

        return $keys;
    }
}
