<?php

declare(strict_types=1);

use App\Features\Health\Actions\RefreshReverbCheckAction;
use App\Features\Health\DTOs\ReverbReadingData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Exceptions\ForbiddenException;
use App\Features\Health\Support\ReverbReadings;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\LocalListener;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Tests\Support\Thrown;

use function Pest\Laravel\instance;

function healthReverbAction(int $port): RefreshReverbCheckAction
{
    instance(ReverbTargetData::class, new ReverbTargetData('127.0.0.1', $port, true));

    return resolve(RefreshReverbCheckAction::class);
}

it('probes Reverb, stores the reading and returns it', function (): void {
    HealthWorld::freezeClock();
    $listener = LocalListener::open();

    $reading = healthReverbAction($listener->port())->execute(Users::actor(Role::JpgAdmin));
    $stored = resolve(ReverbReadings::class)->latest();

    expect($reading->isReachable)->toBeTrue()
        ->and($reading->checkedAt->equalTo(HealthWorld::now()))->toBeTrue();
    expect($stored)->toBeInstanceOf(ReverbReadingData::class);
    expect($stored?->isReachable)->toBeTrue();

    $listener->close();
});

it('reports an unreachable Reverb and stores that reading', function (): void {
    HealthWorld::freezeClock();
    $listener = LocalListener::open();
    $port = $listener->port();
    $listener->close();

    $reading = healthReverbAction($port)->execute(Users::actor(Role::JpgAdmin));

    expect($reading->isReachable)->toBeFalse()
        ->and(resolve(ReverbReadings::class)->latest()?->isReachable)->toBeFalse();
});

it('reuses a reading younger than thirty seconds and probes again after that', function (): void {
    $clock = HealthWorld::freezeClock();
    $listener = LocalListener::open();
    $action = healthReverbAction($listener->port());
    $admin = Users::actor(Role::JpgAdmin);

    expect($action->execute($admin)->isReachable)->toBeTrue();

    $listener->close();
    $clock->advance('+29 seconds');

    $reused = $action->execute($admin);

    expect($reused->isReachable)->toBeTrue()
        ->and($reused->checkedAt->equalTo(HealthWorld::now()))->toBeTrue();

    $clock->advance('+1 second');

    expect($action->execute($admin)->isReachable)->toBeFalse()
        ->and(RefreshReverbCheckAction::REUSE_SECONDS)->toBe(30);
});

it('refuses everyone but the jpg administrator and audits the attempt', function (string $name): void {
    HealthWorld::freezeClock();
    $listener = LocalListener::open();
    $action = healthReverbAction($listener->port());
    $actor = Users::named($name);

    Thrown::by(fn (): ReverbReadingData => $action->execute($actor), ForbiddenException::class);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['reason'])->toBe('health.view')
        ->and(resolve(ReverbReadings::class)->latest())->toBeNull();

    $listener->close();
})->with(['ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge', 'system']);
