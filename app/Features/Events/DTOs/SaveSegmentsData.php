<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Exceptions\InvalidSegmentException;
use Illuminate\Support\Arr;

final readonly class SaveSegmentsData
{
    /**
     * @param  list<SegmentInputData>  $segments
     */
    public function __construct(
        public int $pageantId,
        public array $segments,
    ) {}

    /**
     * @param  array<array-key, mixed>  $rows
     */
    public static function fromForm(int $pageantId, array $rows): self
    {
        $segments = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $id = Arr::get($row, 'id');
            $label = Arr::get($row, 'label');

            $segments[] = new SegmentInputData(
                id: is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : null,
                label: is_string($label) ? $label : '',
                weightHundredths: WeightFormat::parse(Arr::get($row, 'weight'))
                    ?? throw InvalidSegmentException::field('segments', 'Each segment weight must be a number from 0.01 to 100 with at most two decimals.'),
                isJudged: Arr::get($row, 'is_judged', true) !== false,
                cutSize: self::cut(Arr::get($row, 'cut_size')),
            );
        }

        return new self($pageantId, $segments);
    }

    private static function cut(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $cut = filter_var($value, FILTER_VALIDATE_INT);

        return $cut === false ? throw InvalidSegmentException::field('segments', 'The cut size must be a whole number of candidates.') : $cut;
    }
}
