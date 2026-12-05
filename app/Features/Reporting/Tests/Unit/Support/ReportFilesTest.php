<?php

declare(strict_types=1);

use App\Features\Reporting\Tests\Support\ReportFiles;

it('reads the text of a compressed PDF stream whose last byte is a carriage return', function (): void {
    $suffix = 0;

    while (! str_ends_with((string) gzcompress("BT (Judge 1) Tj ET {$suffix}", 6), "\r")) {
        $suffix++;
    }

    $stream = (string) gzcompress("BT (Judge 1) Tj ET {$suffix}", 6);
    $pdf = "1 0 obj\n<< /Filter /FlateDecode\n/Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj";

    expect(ReportFiles::pdfText($pdf))->toContain('(Judge 1) Tj');
});
