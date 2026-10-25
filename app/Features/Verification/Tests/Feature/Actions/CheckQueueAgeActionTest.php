<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\CheckQueueAgeAction;
use App\Features\Verification\Events\QueueAgeExceeded;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FixedSettings;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\SettingsReader;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

function verificationCheckQueueAge(): int
{
    return resolve(CheckQueueAgeAction::class)->execute(ActorData::system());
}

function verificationSubmittedMinutesAgo(int $minutes, int $seconds = 0): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')->subMinutes($minutes)->subSeconds($seconds);
}

it('alerts when the oldest waiting result is older than the threshold', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $oldest = VerificationWorld::version($event, submittedAt: verificationSubmittedMinutesAgo(45));
    VerificationWorld::version(VerificationWorld::event(), submittedAt: verificationSubmittedMinutesAgo(5));

    expect(verificationCheckQueueAge())->toBe(1);

    Event::assertDispatchedTimes(QueueAgeExceeded::class, 1);
    Event::assertDispatched(
        QueueAgeExceeded::class,
        static fn (QueueAgeExceeded $alert): bool => $alert->oldestVersionId === $oldest
            && $alert->editionId === $event->editionId
            && $alert->ageMinutes === 45
            && $alert->thresholdMinutes === 30,
    );
});

it('stays quiet at exactly the threshold and alerts one second later', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    VerificationWorld::version($event, submittedAt: verificationSubmittedMinutesAgo(30));

    expect(verificationCheckQueueAge())->toBe(0);

    VerificationWorld::version($event, number: 2, submittedAt: verificationSubmittedMinutesAgo(30, 1));

    expect(verificationCheckQueueAge())->toBe(1);
});

it('stays quiet while every waiting result is younger than the threshold', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), submittedAt: verificationSubmittedMinutesAgo(12));

    expect(verificationCheckQueueAge())->toBe(0);

    Event::assertNotDispatched(QueueAgeExceeded::class);
});

it('reads the threshold from the settings', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    app()->instance(SettingsReader::class, FixedSettings::sla(10));
    VerificationWorld::version(VerificationWorld::event(), submittedAt: verificationSubmittedMinutesAgo(12));

    expect(verificationCheckQueueAge())->toBe(1);

    Event::assertDispatched(QueueAgeExceeded::class, static fn (QueueAgeExceeded $alert): bool => $alert->thresholdMinutes === 10 && $alert->ageMinutes === 12);
});

it('counts a result under review as waiting', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), VersionState::UnderReview, submittedAt: verificationSubmittedMinutesAgo(40));

    expect(verificationCheckQueueAge())->toBe(1);
});

it('ignores results that left the queue', function (VersionState $state): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), $state, submittedAt: verificationSubmittedMinutesAgo(90));

    expect(verificationCheckQueueAge())->toBe(0);
})->with([
    'approved' => VersionState::Approved,
    'rejected' => VersionState::Rejected,
    'locked' => VersionState::Locked,
    'reopened' => VersionState::Reopened,
]);

it('alerts about the same result at most once every thirty minutes', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    VerificationWorld::version($event, submittedAt: verificationSubmittedMinutesAgo(45));

    expect(verificationCheckQueueAge())->toBe(1);
    expect(verificationCheckQueueAge())->toBe(0);

    Event::assertDispatchedTimes(QueueAgeExceeded::class, 1);

    VerificationWorld::version(VerificationWorld::event(), submittedAt: verificationSubmittedMinutesAgo(50));

    expect(verificationCheckQueueAge())->toBe(1);
});

it('alerts for each active edition on its own', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $real = VerificationWorld::event();
    $rehearsalEdition = EditionFactory::new()->rehearsal()->active()->createOne()->id;
    $rehearsal = VerificationWorld::event($rehearsalEdition);
    VerificationWorld::version($real, submittedAt: verificationSubmittedMinutesAgo(45));
    VerificationWorld::version($rehearsal, submittedAt: verificationSubmittedMinutesAgo(50));

    expect(verificationCheckQueueAge())->toBe(2);

    $editions = [];

    Event::assertDispatched(QueueAgeExceeded::class, static function (QueueAgeExceeded $alert) use (&$editions): bool {
        $editions[] = $alert->editionId;

        return true;
    });

    sort($editions);

    expect($editions)->toBe([$real->editionId, $rehearsalEdition]);
});

it('ignores editions that are not active and editions without events', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $draftEdition = EditionFactory::new()->real()->draft()->createOne()->id;
    $closedEdition = EditionFactory::new()->real()->closed()->createOne()->id;
    VerificationWorld::version(VerificationWorld::event($draftEdition), submittedAt: verificationSubmittedMinutesAgo(90));
    VerificationWorld::version(VerificationWorld::event($closedEdition), submittedAt: verificationSubmittedMinutesAgo(90));
    VerificationWorld::activeEdition();

    expect(verificationCheckQueueAge())->toBe(0);
});

it('refuses everyone but the system to check the queue age', function (string $name): void {
    Thrown::by(fn () => resolve(CheckQueueAgeAction::class)->execute(Users::named($name)), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge']);

it('checks the queue from the console command', function (): void {
    Event::fake([QueueAgeExceeded::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), submittedAt: verificationSubmittedMinutesAgo(45));

    $exitCode = Artisan::call('sems:verification:check-queue-age');

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Raised 1 queue age alerts.');
    Event::assertDispatchedTimes(QueueAgeExceeded::class, 1);
});
