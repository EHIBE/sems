<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Settings\BrandingLabel;

final class InvalidJudgingActionException extends ProblemException
{
    public const int MINIMUM_REASON_LENGTH = 10;

    public const int MAXIMUM_REASON_LENGTH = 1000;

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors, string $detail): self
    {
        return new self($detail, ['errors' => $errors]);
    }

    public static function forField(string $field, string $message, string $detail): self
    {
        return self::withErrors([$field => [$message]], $detail);
    }

    public static function reasonTooShort(): self
    {
        return self::forField('reason', 'Give a reason of at least '.self::MINIMUM_REASON_LENGTH.' characters.', 'The reason is too short.');
    }

    public static function reasonTooLong(): self
    {
        return self::forField('reason', 'The reason may have at most '.self::MAXIMUM_REASON_LENGTH.' characters.', 'The reason is too long.');
    }

    public static function notAJudgedEvent(): self
    {
        return self::forField('event_id', 'This event is not judged.', 'The event has no judging setup.');
    }

    public static function duplicateAssignment(string $handle): self
    {
        return self::forField('handle', "{$handle} is already a judge of this event.", 'The judge cannot be assigned.');
    }

    public static function roundAlreadyOpen(): self
    {
        return self::forField(
            'assignment',
            'A round of this event has already opened, because a judge has saved scores. Ask '.BrandingLabel::tabulator().' to enter the missing scores from the paper tally.',
            'The judge cannot be removed.',
        );
    }

    public static function assignmentRemoved(): self
    {
        return self::forField('assignment', 'This assignment was removed.', 'The judge assignment is not active.');
    }

    public static function roundNotJudged(): self
    {
        return self::forField('round', 'This round is not a judged round.', 'The round cannot be judged.');
    }

    public static function roundNotReady(): self
    {
        return self::forField('round', 'Judging is not set up for this round yet.', 'The round is not ready for scoring.');
    }

    public static function notComplete(): self
    {
        return self::forField('round', 'Not every active judge has locked this round.', 'The round cannot be tabulated yet.');
    }

    public static function notLocked(): self
    {
        return self::forField('assignment', 'This judge has not locked the round.', 'There is nothing to unlock.');
    }

    public static function resultAlreadyOfficial(): self
    {
        return self::forField(
            'round',
            'The tabulated result of this round is already approved. Reopen or correct that result instead of unlocking the judge.',
            'The round cannot be unlocked.',
        );
    }

    public static function requestAlreadyPending(): self
    {
        return self::forField('round', 'An unlock request for this judge and round is already waiting for '.BrandingLabel::tabulator().'.', 'The unlock request cannot be filed.');
    }

    public static function requestAlreadyAnswered(): self
    {
        return self::forField('request', BrandingLabel::tabulator().' has already answered this request.', 'The unlock request cannot be answered again.');
    }

    public static function photoRequired(): self
    {
        return self::forField('photo', 'A photo of the paper tally is required.', 'The scores cannot be entered.');
    }

    public static function pinCouldNotBeIssued(): self
    {
        return self::forField('pin', 'A PIN could not be generated. Try again.', 'The PIN cannot be issued.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
