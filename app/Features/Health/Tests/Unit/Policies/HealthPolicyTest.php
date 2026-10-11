<?php

declare(strict_types=1);

use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Policies\HealthPolicy;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

function healthActor(string $name): ActorData
{
    return match ($name) {
        'system' => ActorData::system(),
        'judge' => new ActorData(ActorKind::Judge, 9, null, 'HYS-J03'),
        default => new ActorData(ActorKind::User, 1, Role::from($name), $name),
    };
}

it('lets only the jpg administrator see and use the operations pages', function (string $name, bool $allowed): void {
    $policy = new HealthPolicy(new HealthAccess);
    $actor = healthActor($name);

    expect($policy->view($actor))->toBe($allowed)
        ->and($policy->retryJob($actor))->toBe($allowed)
        ->and($policy->triggerBackup($actor))->toBe($allowed);
})->with([
    'jpg_admin' => ['jpg_admin', true],
    'ssg_officer' => ['ssg_officer', false],
    'coa_member' => ['coa_member', false],
    'tvp_staff' => ['tvp_staff', false],
    'volunteer' => ['volunteer', false],
    'judge' => ['judge', false],
    'system' => ['system', false],
]);

it('lets only the system run the scheduled checks and backups', function (string $name, bool $allowed): void {
    $policy = new HealthPolicy(new HealthAccess);

    expect($policy->runScheduled(healthActor($name)))->toBe($allowed);
})->with([
    'system' => ['system', true],
    'jpg_admin' => ['jpg_admin', false],
    'ssg_officer' => ['ssg_officer', false],
    'coa_member' => ['coa_member', false],
    'tvp_staff' => ['tvp_staff', false],
    'volunteer' => ['volunteer', false],
    'judge' => ['judge', false],
]);

it('names the abilities the access matrix tracks', function (): void {
    expect(HealthAccess::VIEW_ABILITY)->toBe('health.view')
        ->and(HealthAccess::RETRY_JOB_ABILITY)->toBe('health.retry_job')
        ->and(HealthAccess::TRIGGER_BACKUP_ABILITY)->toBe('health.trigger_backup')
        ->and(HealthAccess::RUN_SCHEDULED_ABILITY)->toBe('health.run_scheduled');
});
