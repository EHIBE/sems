<?php

declare(strict_types=1);

use App\Features\PublicRanking\Support\SnapshotJson;

it('keeps the zero fraction and writes unicode and slashes as they are', function (): void {
    $json = new SnapshotJson()->encode(['points' => 27.0, 'name' => 'Niño / Café']);

    expect($json)->toBe('{"points":27.0,"name":"Niño / Café"}');
});

it('decodes an object into a payload', function (): void {
    expect(new SnapshotJson()->decode('{"version":3,"final":false}'))->toBe(['version' => 3, 'final' => false]);
});

it('refuses text that is not a json object', function (string $text): void {
    expect(new SnapshotJson()->decode($text))->toBeNull();
})->with([
    'truncated' => ['{"version":3'],
    'a list' => ['[1,2,3]'],
    'a scalar' => ['17'],
    'empty' => [''],
    'binary noise' => ["\x00\xff\xfe"],
]);

it('derives the entity tag from the version and the body', function (): void {
    $json = new SnapshotJson;

    $first = $json->etag(17, '{"version":17}');

    expect($first)->toMatch('/^"v17-[0-9a-f]{12}"$/');
    expect($json->etag(17, '{"version":17}'))->toBe($first);
    expect($json->etag(18, '{"version":17}'))->not->toBe($first);
    expect($json->etag(17, '{"version":17,"final":true}'))->not->toBe($first);
});
