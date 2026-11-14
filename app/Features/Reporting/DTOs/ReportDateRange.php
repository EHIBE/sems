<?php

declare(strict_types=1);

namespace App\Features\Reporting\DTOs;

use App\Features\Reporting\Exceptions\InvalidExportException;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class ReportDateRange
{
    public const int MAXIMUM_DAYS = 31;

    private const string DATE_FORMAT = 'Y-m-d';

    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to)
    {
        if ($from->startOfDay()->greaterThan($to->startOfDay())) {
            throw InvalidExportException::dateRangeInvalid();
        }

        if ($from->startOfDay()->diffInDays($to->startOfDay()) + 1 > self::MAXIMUM_DAYS) {
            throw InvalidExportException::dateRangeTooWide(self::MAXIMUM_DAYS);
        }
    }

    public static function fromInput(mixed $from, mixed $to, string $timezone): self
    {
        return new self(self::date($from, $timezone), self::date($to, $timezone));
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->from->startOfDay()->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->to->endOfDay()->utc();
    }

    public function label(): string
    {
        return $this->from->format('j M Y').' to '.$this->to->format('j M Y');
    }

    private static function date(mixed $value, string $timezone): CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}/', $value) !== 1) {
            throw InvalidExportException::dateRangeRequired();
        }

        try {
            $date = CarbonImmutable::createFromFormat(self::DATE_FORMAT, substr($value, 0, 10), $timezone);
        } catch (Throwable) {
            throw InvalidExportException::dateRangeInvalid();
        }

        if (! $date instanceof CarbonImmutable || $date->format(self::DATE_FORMAT) !== substr($value, 0, 10)) {
            throw InvalidExportException::dateRangeInvalid();
        }

        return $date->startOfDay();
    }
}
