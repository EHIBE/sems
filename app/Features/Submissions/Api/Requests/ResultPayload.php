<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Support\RawScore;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

final class ResultPayload
{
    private const int MAX_ENTRIES = 500;

    private const int MAX_RANK = 65535;

    private const int MAX_PHOTOS = 3;

    private const int MAX_REMARKS = 2000;

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'client_created_at' => ['nullable', 'date'],
            'entries' => ['required', 'array', 'min:1', 'max:'.self::MAX_ENTRIES],
            'entries.*' => ['array'],
            'entries.*.event_entry_id' => ['required', 'integer', 'min:1'],
            'entries.*.status' => ['required', 'string', Rule::enum(EntryStatus::class)],
            'entries.*.rank' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_RANK],
            'entries.*.raw_score' => ['nullable', 'regex:'.RawScore::INPUT_PATTERN],
            'entries.*.period_scores' => ['nullable', 'array', 'list', 'min:1', 'max:'.(MatchSettingsData::MAX_PERIODS + 1)],
            'entries.*.period_scores.*' => ['integer', 'between:0,'.MatchSettingsData::MAX_PERIOD_SCORE],
            'remarks' => ['nullable', 'string', 'max:'.self::MAX_REMARKS],
            'photos_expected' => ['sometimes', 'integer', 'between:0,'.self::MAX_PHOTOS],
        ];
    }

    /**
     * @return array<int, ResultEntryData>
     */
    public static function entries(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $entries = [];

        foreach (array_values($raw) as $index => $entry) {
            if (is_array($entry)) {
                $entries[] = self::entry($entry, $index);
            }
        }

        return $entries;
    }

    public static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function moment(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value) : null;
    }

    public static function integer(mixed $value, ?int $default = null): ?int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * @param  array<array-key, mixed>  $entry
     */
    private static function entry(array $entry, int $index): ResultEntryData
    {
        $status = $entry['status'] ?? null;

        return new ResultEntryData(
            eventEntryId: self::integer($entry['event_entry_id'] ?? null, 0) ?? 0,
            status: is_string($status) ? (EntryStatus::tryFrom($status) ?? EntryStatus::Competing) : EntryStatus::Competing,
            rank: self::integer($entry['rank'] ?? null),
            rawScoreThousandths: self::score($entry['raw_score'] ?? null, $index),
            periodScores: self::periods($entry['period_scores'] ?? null, $index),
        );
    }

    /**
     * @return list<int>|null
     */
    private static function periods(mixed $periods, int $index): ?array
    {
        if ($periods === null || $periods === []) {
            return null;
        }

        $scores = [];

        foreach (is_array($periods) && array_is_list($periods) && count($periods) <= MatchSettingsData::MAX_PERIODS + 1 ? $periods : [null] as $score) {
            $scores[] = is_int($score) || (is_string($score) && ctype_digit($score)) ? (int) $score : throw InvalidResultException::forField(
                "entries.{$index}.period_scores",
                'Each period score must be a whole number from 0 to '.MatchSettingsData::MAX_PERIOD_SCORE.'.',
            );
        }

        return $scores;
    }

    private static function score(mixed $score, int $index): ?int
    {
        if ($score === null || $score === '') {
            return null;
        }

        $thousandths = is_int($score) || is_float($score) || is_string($score) ? RawScore::fromInput($score) : null;

        return $thousandths ?? throw InvalidResultException::forField(
            "entries.{$index}.raw_score",
            'The raw score must be a number from 0 to 99999.999 with at most three decimals.',
        );
    }
}
