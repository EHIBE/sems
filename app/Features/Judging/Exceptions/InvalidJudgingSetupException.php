<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Features\Judging\Support\FixedPoint;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidJudgingSetupException extends ProblemException
{
    public const string DETAIL = 'The judging setup cannot be saved.';

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors, string $detail = self::DETAIL): self
    {
        return new self($detail, ['errors' => $errors]);
    }

    public static function forField(string $field, string $message): self
    {
        return self::withErrors([$field => [$message]]);
    }

    public static function weightsDoNotTotal(int $totalHundredths, int $expectedHundredths): self
    {
        $message = 'Weights total '.FixedPoint::toText($totalHundredths, FixedPoint::HUNDREDTHS).', expected '.FixedPoint::toText($expectedHundredths, FixedPoint::HUNDREDTHS);

        return self::withErrors(['criteria' => [$message]], $message);
    }

    public static function frozen(): self
    {
        return self::forField('scale', 'Scores already exist for this event, so the scale and the criteria can no longer change.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
