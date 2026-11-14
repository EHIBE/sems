<?php

declare(strict_types=1);

namespace App\Features\Reporting\Tests\Support;

use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

final class ReportFiles
{
    public const string BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    public static function bytes(BinaryFileResponse $response): string
    {
        $contents = file_get_contents($response->getFile()->getPathname());

        if ($contents === false) {
            throw new RuntimeException('The export file is missing.');
        }

        return $contents;
    }

    /**
     * @return list<list<string>>
     */
    public static function csv(string $bytes): array
    {
        $handle = fopen('php://temp', 'w+b');

        if ($handle === false) {
            throw new RuntimeException('A temporary stream could not be opened.');
        }

        fwrite($handle, substr($bytes, strlen(self::BYTE_ORDER_MARK)));
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rows[] = array_map(static fn (?string $cell): string => $cell ?? '', $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<mixed>>
     */
    public static function xlsx(BinaryFileResponse $response): array
    {
        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());

        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }

        $reader->close();

        return $rows;
    }

    public static function xlsxSheetXml(BinaryFileResponse $response): string
    {
        $zip = new ZipArchive;

        if ($zip->open($response->getFile()->getPathname()) !== true) {
            throw new RuntimeException('The workbook could not be opened.');
        }

        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        return is_string($xml) ? $xml : '';
    }

    public static function pdfPageCount(string $bytes): int
    {
        $count = preg_match_all('/\/Type\s*\/Page[^s]/', $bytes);

        return $count === false ? 0 : $count;
    }

    public static function pdfText(string $bytes): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $bytes, $streams);

        $text = '';

        foreach ($streams[1] as $stream) {
            $decoded = @gzuncompress($stream);
            $text .= $decoded === false ? '' : $decoded;
        }

        return mb_convert_encoding(str_replace(["\0", '\\(', '\\)'], ['', '(', ')'], $text), 'UTF-8', 'ISO-8859-1');
    }
}
