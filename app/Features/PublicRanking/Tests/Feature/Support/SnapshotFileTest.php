<?php

declare(strict_types=1);

use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Tests\Support\Thrown;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('creates the directory and writes the document', function (): void {
    $path = SnapshotPath::fresh();
    $json = '{"version":1,"generated_at":"2026-12-14T16:05:00+08:00"}';

    SnapshotPath::file($path)->write(1, $json);

    expect(file_get_contents($path))->toBe($json);
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('replaces the previous document in one step', function (): void {
    $path = SnapshotPath::fresh();
    $file = SnapshotPath::file($path);
    $file->write(1, '{"version":1,"generated_at":"a"}');

    $file->write(2, '{"version":2,"generated_at":"b"}');

    expect(file_get_contents($path))->toBe('{"version":2,"generated_at":"b"}');
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('keeps the previous document and removes the temporary file when the replacement fails', function (): void {
    $path = SnapshotPath::fresh();
    SnapshotPath::file($path)->write(1, '{"version":1,"generated_at":"a"}');
    $failing = SnapshotPath::file($path, SnapshotPath::refusingMover());

    $exception = Thrown::by(static function () use ($failing): void {
        $failing->write(2, '{"version":2,"generated_at":"b"}');
    }, SnapshotWriteException::class);

    expect($exception->getMessage())->toContain('previous file is unchanged');
    expect(file_get_contents($path))->toBe('{"version":1,"generated_at":"a"}');
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('leaves nothing behind when the first write fails', function (): void {
    $path = SnapshotPath::fresh();
    $failing = SnapshotPath::file($path, SnapshotPath::refusingMover());

    Thrown::by(static function () use ($failing): void {
        $failing->write(1, '{"version":1}');
    }, SnapshotWriteException::class);

    expect(file_exists($path))->toBeFalse();
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('refuses a document that does not carry the version it is written for', function (string $json): void {
    $path = SnapshotPath::fresh();
    $file = SnapshotPath::file($path);

    Thrown::by(static function () use ($file, $json): void {
        $file->write(3, $json);
    }, SnapshotWriteException::class);

    expect(file_exists($path))->toBeFalse();
})->with([
    'another version' => ['{"version":2}'],
    'no version' => ['{"standings":[]}'],
    'not json' => ['<html>'],
    'a list' => ['[3]'],
]);

it('reports the version and the generation time of the file on disk', function (): void {
    $path = SnapshotPath::fresh();
    $file = SnapshotPath::file($path);

    expect($file->currentVersion())->toBeNull();
    expect($file->contents())->toBeNull();
    expect($file->matches(1, 'a'))->toBeFalse();

    $file->write(4, '{"version":4,"generated_at":"2026-12-14T16:05:00+08:00"}');

    expect($file->currentVersion())->toBe(4);
    expect($file->contents())->toBe('{"version":4,"generated_at":"2026-12-14T16:05:00+08:00"}');
    expect($file->matches(4, '2026-12-14T16:05:00+08:00'))->toBeTrue();
    expect($file->matches(4, '2026-12-14T16:06:00+08:00'))->toBeFalse();
    expect($file->matches(5, '2026-12-14T16:05:00+08:00'))->toBeFalse();
});

it('treats a damaged file as having no version', function (): void {
    $path = SnapshotPath::fresh();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"version":');

    $file = SnapshotPath::file($path);

    expect($file->currentVersion())->toBeNull();
    expect($file->matches(1, 'a'))->toBeFalse();
});

it('cannot write when the directory is a file', function (): void {
    $path = SnapshotPath::fresh();
    mkdir(dirname($path), 0755, true);
    file_put_contents(dirname($path).DIRECTORY_SEPARATOR.'blocker', 'x');
    $file = SnapshotPath::file(dirname($path).DIRECTORY_SEPARATOR.'blocker'.DIRECTORY_SEPARATOR.'standings.json');

    Thrown::by(static function () use ($file): void {
        $file->write(1, '{"version":1}');
    }, SnapshotWriteException::class);

    expect(is_file(dirname($path).DIRECTORY_SEPARATOR.'blocker'))->toBeTrue();
});
