<?php

declare(strict_types=1);

use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Models\Queries\FailedJobList;
use App\Features\Health\Tests\Support\QueueRows;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

function healthFailedJobList(): FailedJobList
{
    return new FailedJobList(resolve(ConnectionInterface::class), new QueueTablesData('jobs', 'failed_jobs'));
}

it('is empty when no job has failed', function (): void {
    $page = healthFailedJobList()->page(1, 25);

    expect($page->jobs)->toBe([])
        ->and($page->total)->toBe(0);
});

it('lists the newest failure first with its name, queue, time and first error line', function (): void {
    QueueRows::failed('uuid-old', failedAt: '2026-12-14 03:00:00', displayName: 'App\\Jobs\\Old');
    $newest = QueueRows::failed('uuid-new', failedAt: '2026-12-14 05:30:00', displayName: 'App\\Jobs\\New', queue: 'notifications');

    $page = healthFailedJobList()->page(1, 25);

    expect($page->total)->toBe(2)
        ->and($page->jobs)->toHaveCount(2)
        ->and($page->jobs[0]->id)->toBe($newest)
        ->and($page->jobs[0]->uuid)->toBe('uuid-new')
        ->and($page->jobs[0]->name)->toBe('App\\Jobs\\New')
        ->and($page->jobs[0]->queue)->toBe('notifications')
        ->and($page->jobs[0]->failedAt->toIso8601String())->toBe('2026-12-14T05:30:00+00:00')
        ->and($page->jobs[0]->summary)->toBe('RuntimeException: The mailer refused the message in /app/Mailer.php:12')
        ->and($page->jobs[1]->name)->toBe('App\\Jobs\\Old');
});

it('pages through the failures and reports the full total', function (): void {
    for ($number = 1; $number <= 27; $number++) {
        QueueRows::failed("uuid-{$number}");
    }

    $first = healthFailedJobList()->page(1, 25);
    $second = healthFailedJobList()->page(2, 25);

    expect($first->jobs)->toHaveCount(25)
        ->and($second->jobs)->toHaveCount(2)
        ->and($first->total)->toBe(27)
        ->and($second->total)->toBe(27)
        ->and($second->jobs[1]->uuid)->toBe('uuid-1');
});

it('caps a page at one hundred rows and treats a page below one as the first', function (): void {
    for ($number = 1; $number <= 105; $number++) {
        QueueRows::failed("uuid-{$number}");
    }

    $capped = healthFailedJobList()->page(0, 500);

    expect($capped->jobs)->toHaveCount(100)
        ->and($capped->jobs[0]->uuid)->toBe('uuid-105')
        ->and(FailedJobList::MAX_PER_PAGE)->toBe(100);
});

it('names a job whose payload cannot be read', function (): void {
    $id = QueueRows::failed('uuid-bad');
    DB::table('failed_jobs')->where('id', $id)->update(['payload' => 'not json']);

    $page = healthFailedJobList()->page(1, 25);

    expect($page->jobs[0]->name)->toBe('Unknown job');
});

it('cuts a long first error line and keeps only the first line', function (): void {
    QueueRows::failed('uuid-long', exception: str_repeat('x', 400)."\nsecond line that must not appear");

    $summary = healthFailedJobList()->page(1, 25)->jobs[0]->summary;

    expect(mb_strlen($summary))->toBeLessThanOrEqual(203)
        ->and($summary)->not->toContain('second line');
});

it('never carries the payload data into the list', function (): void {
    QueueRows::failed('uuid-secret', secret: 'PIN-482913');

    $encoded = json_encode(healthFailedJobList()->page(1, 25), JSON_THROW_ON_ERROR);

    expect($encoded)->not->toContain('PIN-482913');
});
