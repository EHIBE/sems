<?php

declare(strict_types=1);

use App\Features\Health\Support\ByteSize;

it('formats byte counts in the largest fitting unit', function (int $bytes, string $expected): void {
    expect(ByteSize::format($bytes))->toBe($expected);
})->with([
    'zero' => [0, '0 B'],
    'just under a kilobyte' => [1023, '1,023 B'],
    'a kilobyte' => [1024, '1.0 KB'],
    'one and a half kilobytes' => [1536, '1.5 KB'],
    'a megabyte' => [1048576, '1.0 MB'],
    'five gigabytes' => [5368709120, '5.0 GB'],
    'a negative count' => [-5, '0 B'],
]);

it('accepts a float count', function (): void {
    expect(ByteSize::format(2048.0))->toBe('2.0 KB');
});
