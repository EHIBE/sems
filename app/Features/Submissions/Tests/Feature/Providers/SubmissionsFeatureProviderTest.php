<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Submissions\Actions\PurgeResultsAction;
use App\Features\Submissions\Api\Middleware\EnforceIdempotency;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\Contracts\VersionAttachments;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\Queries\EloquentEventResultGuard;
use App\Features\Submissions\Models\Queries\EloquentOfficialResults;
use App\Features\Submissions\Models\Queries\EloquentPendingForfeitReports;
use App\Features\Submissions\Models\Queries\EloquentReleasableResults;
use App\Features\Submissions\Models\Queries\EloquentResultVersions;
use App\Features\Submissions\Models\Queries\EloquentVersionAttachments;
use App\Features\Submissions\Models\Queries\NoRejectionReasons;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\AttachmentPolicy;
use App\Features\Submissions\Policies\ForfeitReportPolicy;
use App\Features\Submissions\Policies\IdempotencyKeyPolicy;
use App\Features\Submissions\Policies\ResultVersionPolicy;
use App\Features\Submissions\Providers\SubmissionsFeatureProvider;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('binds the public contracts to their query implementations', function (string $contract, string $implementation): void {
    $bound = app($contract);

    expect(is_object($bound) ? $bound::class : null)->toBe($implementation);
})->with([
    'result versions' => [ResultVersions::class, EloquentResultVersions::class],
    'official results' => [OfficialResults::class, EloquentOfficialResults::class],
    'releasable results' => [ReleasableResults::class, EloquentReleasableResults::class],
    'version attachments' => [VersionAttachments::class, EloquentVersionAttachments::class],
    'pending forfeit reports' => [PendingForfeitReports::class, EloquentPendingForfeitReports::class],
    'event result guard' => [EventResultGuard::class, EloquentEventResultGuard::class],
]);

it('registers the no-reasons default for the rejection reasons that Verification replaces', function (): void {
    new SubmissionsFeatureProvider(app())->register();

    $default = resolve(RejectionReasons::class);

    expect($default)->toBeInstanceOf(NoRejectionReasons::class);
    expect($default->forVersions([1, 2, 3]))->toBe([]);
});

it('resolves the rejection reasons to an implementation of the contract in the application', function (): void {
    expect(resolve(RejectionReasons::class))->toBeInstanceOf(RejectionReasons::class);
});

it('registers the policies of its models', function (string $model, string $policy): void {
    $registered = Gate::getPolicyFor($model);

    expect(is_object($registered) ? $registered::class : null)->toBe($policy);
})->with([
    'result version' => [ResultVersion::class, ResultVersionPolicy::class],
    'attachment' => [Attachment::class, AttachmentPolicy::class],
    'forfeit report' => [ForfeitReport::class, ForfeitReportPolicy::class],
    'idempotency key' => [IdempotencyKey::class, IdempotencyKeyPolicy::class],
]);

it('registers the results purger at position 20', function (): void {
    $classes = [];

    foreach (Container::getInstance()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $classes[] = $purger::class;
        }
    }

    $attributes = new ReflectionClass(PurgeResultsAction::class)->getAttributes(PurgeOrder::class);

    expect($classes)->toContain(PurgeResultsAction::class)
        ->and($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->position)->toBe(20);
});

it('registers the volunteer routes with their names', function (string $name, string $method, string $uri): void {
    $route = Route::getRoutes()->getByName($name);

    expect($route)->not->toBeNull();
    expect($route?->uri())->toBe($uri);
    expect($route?->methods())->toContain($method);
})->with([
    'submit' => ['api.volunteer.results.store', 'POST', 'api/v1/volunteer/events/{event}/results'],
    'edit' => ['api.volunteer.results.update', 'PUT', 'api/v1/volunteer/results/{version}'],
    'photo' => ['api.volunteer.results.attachments.store', 'POST', 'api/v1/volunteer/results/{version}/attachments'],
    'forfeit report' => ['api.volunteer.forfeit-reports.store', 'POST', 'api/v1/volunteer/events/{event}/forfeit-reports'],
    'forfeit photo' => ['api.volunteer.forfeit-reports.attachments.store', 'POST', 'api/v1/volunteer/forfeit-reports/{report}/attachments'],
    'history' => ['api.volunteer.results.index', 'GET', 'api/v1/volunteer/results'],
    'event detail' => ['api.volunteer.events.show', 'GET', 'api/v1/volunteer/events/{event}'],
    'attachment' => ['api.attachments.show', 'GET', 'api/v1/attachments/{attachment}'],
    'staff attachment' => ['staff.attachments.show', 'GET', 'staff/attachments/{attachment}'],
]);

it('protects every create route with the idempotency middleware', function (string $name): void {
    $middleware = Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [];

    expect($middleware)->toContain(EnforceIdempotency::class);
})->with([
    'api.volunteer.results.store',
    'api.volunteer.results.attachments.store',
    'api.volunteer.forfeit-reports.store',
    'api.volunteer.forfeit-reports.attachments.store',
]);

it('keeps the staff attachment route behind the session guard and the volunteer routes behind the token guard', function (): void {
    $staff = Route::getRoutes()->getByName('staff.attachments.show')?->gatherMiddleware() ?? [];
    $volunteer = Route::getRoutes()->getByName('api.attachments.show')?->gatherMiddleware() ?? [];

    expect($staff)->toContain('web')->toContain('auth')
        ->and($volunteer)->toContain('auth:sanctum');
});

it('registers the idempotency prune command', function (): void {
    expect(array_key_exists('sems:idempotency:prune', Artisan::all()))->toBeTrue();
});
