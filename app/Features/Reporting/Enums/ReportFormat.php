<?php

declare(strict_types=1);

namespace App\Features\Reporting\Enums;

use App\Features\Reporting\Exceptions\InvalidExportException;

enum ReportFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';
    case Pdf = 'pdf';
    case Json = 'json';

    public static function fromInput(mixed $value): self
    {
        $format = is_string($value) ? self::tryFrom($value) : null;

        if (! $format instanceof self) {
            throw InvalidExportException::unknownFormat();
        }

        return $format;
    }

    public function label(): string
    {
        return match ($this) {
            self::Csv => 'CSV (.csv)',
            self::Xlsx => 'Excel (.xlsx)',
            self::Pdf => 'PDF (.pdf)',
            self::Json => 'JSON (.json)',
        };
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv; charset=UTF-8',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Pdf => 'application/pdf',
            self::Json => 'application/json',
        };
    }
}
