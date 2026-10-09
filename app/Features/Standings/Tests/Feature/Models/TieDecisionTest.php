<?php

declare(strict_types=1);

use App\Features\Standings\Models\TieDecision;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\TieDecisionFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Tests\Support\Thrown;

it('casts the departments and the order to arrays and reads them as whole numbers', function (): void {
    $decision = TieDecisionFactory::new()->covering([3, 1], [1, 3])->createOne();
    $fresh = TieDecision::query()->findOrFail($decision->id);
    $input = $fresh->toInput();

    expect($fresh->department_ids)->toBe([3, 1]);
    expect($fresh->decided_order)->toBe([1, 3]);
    expect($fresh->created_at)->toBeInstanceOf(CarbonImmutable::class);
    expect($input->id)->toBe($decision->id);
    expect($input->departmentIds)->toBe([3, 1]);
    expect($input->decidedOrder)->toBe([1, 3]);
});

it('leaves out stored values that are not whole numbers so the engine rejects the decision', function (): void {
    $decision = TieDecisionFactory::new()->createOne(['department_ids' => [1, 'two', 3], 'decided_order' => [3, null, 1]]);

    $input = TieDecision::query()->findOrFail($decision->id)->toInput();

    expect($input->departmentIds)->toBe([1, 3]);
    expect($input->decidedOrder)->toBe([3, 1]);
});

it('refuses to change a decision', function (): void {
    $decision = TieDecisionFactory::new()->createOne();
    $decision->reason = 'Changed my mind later on.';

    Thrown::by(static function () use ($decision): void {
        $decision->save();
    }, ImmutableRecordException::class);

    expect(TieDecision::query()->findOrFail($decision->id)->reason)->not->toBe('Changed my mind later on.');
});

it('refuses to delete a decision', function (): void {
    $decision = TieDecisionFactory::new()->createOne();

    Thrown::by(static function () use ($decision): void {
        $decision->delete();
    }, ImmutableRecordException::class);

    expect(TieDecision::query()->count())->toBe(1);
});

it('needs an existing edition and an existing user', function (): void {
    expect(static fn (): TieDecision => TieDecisionFactory::new()->forEdition(999_999)->createOne())->toThrow(QueryException::class);
    expect(static fn (): TieDecision => TieDecisionFactory::new()->decidedBy(999_999)->createOne())->toThrow(QueryException::class);
});

it('fills only the columns the fillable list names and refuses the rest', function (): void {
    $decision = new TieDecision;
    $decision->fill(['reason' => 'Some reason here.']);

    expect($decision->getAttributes())->toBe(['reason' => 'Some reason here.']);
    expect(static fn (): TieDecision => (new TieDecision)->fill(['id' => 99, 'created_at' => '2000-01-01 00:00:00']))->toThrow(MassAssignmentException::class);
});
