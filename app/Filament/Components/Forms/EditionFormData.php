<?php

declare(strict_types=1);

namespace App\Filament\Components\Forms;

use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\Enums\EditionKind;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use InvalidArgumentException;

final class EditionFormData
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function edition(array $data, ?int $id, EditionKind $kind): SaveEditionData
    {
        return new SaveEditionData(
            id: $id,
            name: Arr::string($data, 'name'),
            year: self::integer($data, 'year'),
            startsOn: CarbonImmutable::parse(Arr::string($data, 'starts_on')),
            endsOn: CarbonImmutable::parse(Arr::string($data, 'ends_on')),
            releaseDelayMinutes: self::integer($data, 'release_delay_minutes'),
            kind: $kind,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function rehearsal(array $data, ?int $copyFromEditionId = null): CreateRehearsalEditionData
    {
        return new CreateRehearsalEditionData(
            name: Arr::string($data, 'name'),
            year: self::integer($data, 'year'),
            startsOn: CarbonImmutable::parse(Arr::string($data, 'starts_on')),
            endsOn: CarbonImmutable::parse(Arr::string($data, 'ends_on')),
            releaseDelayMinutes: self::integer($data, 'release_delay_minutes'),
            copyFromEditionId: $copyFromEditionId,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function integer(array $data, string $key): int
    {
        $value = Arr::get($data, $key);

        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int) $value;
        }

        if (! is_int($value)) {
            throw new InvalidArgumentException("The {$key} value must be a whole number.");
        }

        return $value;
    }
}
