<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Support\FixedPoint;

final readonly class SaveJudgingSetupData
{
    public const int NAME_MAX_LENGTH = 255;

    public const int INVALID_WEIGHT = -1;

    public const string OUT_OF_WEIGHT_MAXIMUM = '100';

    /**
     * @param  list<CriterionInputData>  $criteria  In sequence order
     */
    public function __construct(
        public int $eventId,
        public JudgeMethod $method,
        public ?ScaleData $scale,
        public array $criteria,
    ) {}

    /**
     * @param  array<string, mixed>  $form
     */
    public static function fromForm(int $eventId, array $form): self
    {
        $isScoredOutOfWeight = ($form['score_out_of_weight'] ?? false) === true;

        return new self(
            $eventId,
            self::method($form['method'] ?? null),
            self::scale($form['scale_min'] ?? null, $isScoredOutOfWeight ? self::OUT_OF_WEIGHT_MAXIMUM : ($form['scale_max'] ?? null), $form['scale_step'] ?? null, $isScoredOutOfWeight),
            self::criteria($form['criteria'] ?? []),
        );
    }

    private static function method(mixed $value): JudgeMethod
    {
        if ($value instanceof JudgeMethod) {
            return $value;
        }

        return is_string($value) ? (JudgeMethod::tryFrom($value) ?? JudgeMethod::Unset) : JudgeMethod::Unset;
    }

    private static function scale(mixed $min, mixed $max, mixed $step, bool $isScoredOutOfWeight): ?ScaleData
    {
        $minThousandths = self::decimal($min, FixedPoint::THOUSANDTHS);
        $maxThousandths = self::decimal($max, FixedPoint::THOUSANDTHS);
        $stepThousandths = self::decimal($step, FixedPoint::THOUSANDTHS);

        if ($minThousandths === null || $maxThousandths === null || $stepThousandths === null) {
            return null;
        }

        return new ScaleData($minThousandths, $maxThousandths, $stepThousandths, $isScoredOutOfWeight);
    }

    private static function decimal(mixed $value, int $decimals): ?int
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        return FixedPoint::parse((string) $value, $decimals);
    }

    /**
     * @return list<CriterionInputData>
     */
    private static function criteria(mixed $rows): array
    {
        $criteria = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row)) {
                $criteria[] = self::criterion($row);
            }
        }

        return $criteria;
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function criterion(array $row): CriterionInputData
    {
        $id = $row['id'] ?? null;
        $name = $row['name'] ?? '';

        return new CriterionInputData(
            is_numeric($id) ? (int) $id : null,
            is_string($name) ? trim($name) : '',
            self::decimal($row['weight'] ?? null, FixedPoint::HUNDREDTHS) ?? self::INVALID_WEIGHT,
        );
    }
}
