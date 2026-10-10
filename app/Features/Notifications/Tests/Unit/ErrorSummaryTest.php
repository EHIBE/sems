<?php

declare(strict_types=1);

use App\Features\Notifications\Support\ErrorSummary;
use Illuminate\Database\QueryException;

it('starts with the short class name of the exception', function (): void {
    expect(ErrorSummary::of(new RuntimeException('Connection refused')))->toBe('RuntimeException: Connection refused');
});

it('replaces every link so that keys and signatures in a query string never reach the log', function (): void {
    $summary = ErrorSummary::of(new RuntimeException('POST https://reverb.example:8080/apps/1/events?auth_key=TOPSECRET failed'));

    expect($summary)->toBe('RuntimeException: POST [url] failed');
});

it('keeps the statement and the bound values of a database error out of the summary', function (): void {
    $driver = new PDOException('SQLSTATE[23000]: Integrity constraint violation', 23000);
    $query = new QueryException('mysql', 'insert into notifications (data) values (?)', ['{"body":"Your final ranking was rejected. Reason: unreadable"}'], $driver);

    $summary = ErrorSummary::of($query);

    expect($summary)->toBe('QueryException: database error 23000');
    expect($summary)->not->toContain('rejected');
    expect($query->getMessage())->toContain('rejected');
});

it('collapses line breaks and runs of spaces', function (): void {
    expect(ErrorSummary::trim("first line\n\n  second\tline"))->toBe('first line second line');
});

it('cuts the text to five hundred characters', function (): void {
    expect(mb_strlen(ErrorSummary::trim(str_repeat('é', 900))))->toBe(500);
    expect(ErrorSummary::LIMIT)->toBe(500);
});
