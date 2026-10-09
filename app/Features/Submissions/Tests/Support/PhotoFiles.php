<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

final class PhotoFiles
{
    public static function jpeg(int $width = 40, int $height = 20): string
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, 0xC8102E);

        ob_start();
        imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }

    public static function jpegWithExif(): string
    {
        $jpeg = self::jpeg();
        $tiff = "MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01".pack('n', 1)."\x00\x00\x00\x00\x00\x00";
        $segment = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\x00\x00".$tiff;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }

    public static function webp(): string
    {
        $image = imagecreatetruecolor(30, 30);
        imagefilledrectangle($image, 0, 0, 29, 29, 0x0B5D33);

        ob_start();
        imagewebp($image, null, 80);

        return (string) ob_get_clean();
    }

    public static function phpScript(): string
    {
        return '<?php echo shell_exec($_GET["c"]);';
    }

    public static function oversized(): string
    {
        return self::jpeg().str_repeat("\x00", 1572864);
    }
}
