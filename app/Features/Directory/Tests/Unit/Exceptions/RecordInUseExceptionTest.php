<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ProblemType;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\QueryException;

function integrityViolation(string $sqlState, int $driverCode, string $message): QueryException
{
    $driverError = new PDOException("SQLSTATE[{$sqlState}]: {$message}");
    $driverError->errorInfo = [$sqlState, $driverCode, $message];

    return new QueryException('testing', 'delete from "departments" where "id" = ?', [1], $driverError);
}

it('recognises a SQLite and a MySQL foreign key violation as a record in use', function (int $driverCode, string $message): void {
    expect(RecordInUseException::isCausedBy(integrityViolation('23000', $driverCode, $message)))->toBeTrue();
})->with([
    'sqlite' => [19, 'FOREIGN KEY constraint failed'],
    'mysql' => [1451, 'Cannot delete or update a parent row: a foreign key constraint fails'],
]);

it('does not mistake any other database error for a record in use', function (string $sqlState, int $driverCode, string $message): void {
    expect(RecordInUseException::isCausedBy(integrityViolation($sqlState, $driverCode, $message)))->toBeFalse();
})->with([
    'not null' => ['23000', 19, 'NOT NULL constraint failed: departments.code'],
    'syntax error' => ['42000', 1064, 'You have an error in your SQL syntax'],
    'connection lost' => ['HY000', 2006, 'MySQL server has gone away'],
]);

it('describes the problem as a 422 validation failure that names the record', function (): void {
    $violation = integrityViolation('23000', 19, 'FOREIGN KEY constraint failed');

    $exception = RecordInUseException::for('category', $violation);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemType()->status())->toBe(422)
        ->and($exception->problemDetail())->toBe('This category is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'category'])
        ->and($exception->getPrevious())->toBe($violation);
});

it('keeps the SQL out of the problem detail', function (): void {
    $exception = RecordInUseException::for(
        'department',
        integrityViolation('23000', 19, 'FOREIGN KEY constraint failed'),
    );

    expect($exception->problemDetail())->not->toContain('delete from');
});
