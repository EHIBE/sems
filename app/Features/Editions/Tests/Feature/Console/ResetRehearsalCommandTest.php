<?php

declare(strict_types=1);

use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

/**
 * @param  array<string, mixed>  $parameters
 */
function rehearsalCommand(array $parameters = []): PendingCommand
{
    $command = artisan('sems:rehearsal:reset', $parameters);
    assert($command instanceof PendingCommand);

    return $command;
}

it('resets the only rehearsal edition when no id is given', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne(['name' => 'Dress rehearsal']);
    Edition::factory()->real()->active()->createOne();

    rehearsalCommand(['--force' => true])
        ->expectsOutputToContain('Dress rehearsal')
        ->assertSuccessful();

    expect(AuditLogReader::all())->toHaveCount(1);
    expect(AuditLogReader::all()[0]['edition_id'])->toBe($edition->id);
});

it('resets the edition named by its id', function (): void {
    $first = Edition::factory()->rehearsal()->createOne();
    Edition::factory()->rehearsal()->createOne();

    rehearsalCommand(['edition' => (string) $first->id, '--force' => true])->assertSuccessful();

    expect(AuditLogReader::all()[0]['edition_id'])->toBe($first->id);
});

it('asks for the id when several rehearsal editions exist', function (): void {
    Edition::factory()->rehearsal()->count(2)->create();

    rehearsalCommand(['--force' => true])
        ->expectsOutputToContain('more than one rehearsal edition')
        ->assertFailed();

    expect(AuditLogReader::all())->toBe([]);
});

it('reports that there is no rehearsal edition', function (): void {
    Edition::factory()->real()->active()->createOne();

    rehearsalCommand(['--force' => true])
        ->expectsOutputToContain('no rehearsal edition')
        ->assertFailed();
});

it('refuses a real edition even when it is named', function (): void {
    $edition = Edition::factory()->real()->active()->createOne();

    rehearsalCommand(['edition' => (string) $edition->id, '--force' => true])
        ->expectsOutputToContain('Only a rehearsal edition can be reset.')
        ->assertFailed();

    expect(AuditLogReader::all())->toBe([]);
});

it('reports an unknown or malformed id', function (string $id): void {
    rehearsalCommand(['edition' => $id, '--force' => true])
        ->expectsOutputToContain('That edition does not exist.')
        ->assertFailed();
})->with(['9999', 'abc', '1; drop table editions']);

it('asks for confirmation and changes nothing when it is declined', function (): void {
    Edition::factory()->rehearsal()->createOne(['name' => 'Dress rehearsal']);

    rehearsalCommand()
        ->expectsConfirmation('Delete every result of the rehearsal edition "Dress rehearsal"? The scenario (events, entries, points tables, assignments, rounds) stays.', 'no')
        ->expectsOutputToContain('Nothing was changed.')
        ->assertFailed();

    expect(AuditLogReader::all())->toBe([]);
});

it('goes ahead when the confirmation is accepted', function (): void {
    Edition::factory()->rehearsal()->createOne(['name' => 'Dress rehearsal']);

    rehearsalCommand()
        ->expectsConfirmation('Delete every result of the rehearsal edition "Dress rehearsal"? The scenario (events, entries, points tables, assignments, rounds) stays.', 'yes')
        ->assertSuccessful();

    expect(AuditLogReader::all())->toHaveCount(1);
});
