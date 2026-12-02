<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Support\FixedPoint;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class FormValues
{
    public const int INVALID_SCORE = -1;

    public static function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    public static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @return list<ScoreInputData>
     */
    public static function scores(mixed $value): array
    {
        $scores = [];

        foreach (is_array($value) ? $value : [] as $entryId => $row) {
            foreach (is_array($row) ? $row : [] as $criterionId => $cell) {
                $scores[] = new ScoreInputData((int) $entryId, (int) $criterionId, self::thousandths($cell));
            }
        }

        return $scores;
    }

    /**
     * @return array<int, int> Entry id to its score in thousandths, -1 when it is not a number
     */
    public static function segmentScores(mixed $value): array
    {
        $scores = [];

        foreach (is_array($value) ? $value : [] as $entryId => $cell) {
            $scores[(int) $entryId] = self::thousandths($cell);
        }

        return $scores;
    }

    public static function photoBytes(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (! $value instanceof TemporaryUploadedFile) {
            return '';
        }

        $bytes = $value->get();

        return is_string($bytes) ? $bytes : '';
    }

    /**
     * @return list<string>
     */
    public static function photoList(mixed $value): array
    {
        $photos = [];

        foreach (is_array($value) ? $value : [] as $file) {
            $bytes = self::photoBytes($file);

            if ($bytes !== '') {
                $photos[] = $bytes;
            }
        }

        return $photos;
    }

    private static function thousandths(mixed $value): int
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return self::INVALID_SCORE;
        }

        return FixedPoint::parse((string) $value, FixedPoint::THOUSANDTHS) ?? self::INVALID_SCORE;
    }
}
