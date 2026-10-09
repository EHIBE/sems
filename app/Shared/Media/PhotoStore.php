<?php

declare(strict_types=1);

namespace App\Shared\Media;

use ErrorException;
use finfo;
use GdImage;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class PhotoStore
{
    public const int MAX_BYTES = 1572864;

    private const int MAX_PIXELS = 25000000;

    private const array QUALITIES = [85, 70, 55];

    private const array ALLOWED = ['image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    public function __construct(
        private Filesystems $filesystems,
        private string $disk = 'local',
    ) {}

    public function store(string $bytes, string $directory): StoredPhoto
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw PhotoTooLargeException::exceeding(self::MAX_BYTES);
        }

        $mime = $this->detectMime($bytes);
        $image = $this->decode($bytes, $mime);
        $encoded = $this->encode($image, $mime);

        $path = trim($directory, '/').'/'.Str::random(40).'.'.self::ALLOWED[$mime];

        if (! $this->filesystems->disk($this->disk)->put($path, $encoded)) {
            throw new RuntimeException('The photo could not be stored.');
        }

        return new StoredPhoto($this->disk, $path, $mime, strlen($encoded), hash('sha256', $encoded));
    }

    public function delete(string $disk, string $path): void
    {
        $this->filesystems->disk($disk)->delete($path);
    }

    private function detectMime(string $bytes): string
    {
        $mime = new finfo(FILEINFO_MIME_TYPE)->buffer($bytes);

        if ($mime === false || ! array_key_exists($mime, self::ALLOWED)) {
            throw UnsupportedPhotoException::notAPhoto();
        }

        return $mime;
    }

    private function decode(string $bytes, string $mime): GdImage
    {
        $dimensions = getimagesizefromstring($bytes);

        if ($dimensions === false || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] * $dimensions[1] > self::MAX_PIXELS) {
            throw UnsupportedPhotoException::notAPhoto();
        }

        try {
            $image = imagecreatefromstring($bytes);
        } catch (ErrorException) {
            throw UnsupportedPhotoException::notAPhoto();
        }

        if (! $image instanceof GdImage) {
            throw UnsupportedPhotoException::notAPhoto();
        }

        return $mime === 'image/jpeg' ? $this->orient($image, $bytes) : $image;
    }

    private function orient(GdImage $image, string $bytes): GdImage
    {
        $exif = function_exists('exif_read_data') ? $this->readExif($bytes) : [];
        $orientation = $exif['Orientation'] ?? 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    /**
     * @return array<string, mixed>
     */
    private function readExif(string $bytes): array
    {
        try {
            $exif = exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        } catch (ErrorException) {
            return [];
        }

        if (! is_array($exif)) {
            return [];
        }

        /** @var array<string, mixed> $exif */
        return $exif;
    }

    private function encode(GdImage $image, string $mime): string
    {
        foreach (self::QUALITIES as $quality) {
            ob_start();
            $written = $mime === 'image/jpeg' ? imagejpeg($image, null, $quality) : imagewebp($image, null, $quality);
            $encoded = (string) ob_get_clean();

            if ($written && strlen($encoded) <= self::MAX_BYTES) {
                return $encoded;
            }
        }

        throw PhotoTooLargeException::exceeding(self::MAX_BYTES);
    }
}
