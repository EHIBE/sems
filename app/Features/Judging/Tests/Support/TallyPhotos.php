<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use RuntimeException;

final class TallyPhotos
{
    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    public static function jpeg(int $width = 48, int $height = 32): string
    {
        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new RuntimeException('GD could not create an image.');
        }

        ob_start();
        imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }

    public static function notAPhoto(): string
    {
        return 'This is a text file, not a photograph.';
    }
}
