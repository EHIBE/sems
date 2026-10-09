<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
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
            'entries.*.raw_score' => ['nullable', 'numeric', 'min:0', 'max:99999.999', 'decimal:0,3'],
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

        foreach ($raw as $entry) {
            if (is_array($entry)) {
                $entries[] = self::entry($entry);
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
    private static function entry(array $entry): ResultEntryData
    {
        $status = $entry['status'] ?? null;
        $score = $entry['raw_score'] ?? null;

        return new ResultEntryData(
            eventEntryId: self::integer($entry['event_entry_id'] ?? null, 0) ?? 0,
            status: is_string($status) ? (EntryStatus::tryFrom($status) ?? EntryStatus::Competing) : EntryStatus::Competing,
            rank: self::integer($entry['rank'] ?? null),
            rawScoreThousandths: is_int($score) || is_float($score) || (is_string($score) && $score !== '') ? RawScore::fromInput($score) : null,
        );
    }
}
