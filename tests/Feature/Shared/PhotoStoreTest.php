<?php

declare(strict_types=1);

use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use Illuminate\Support\Facades\Storage;

/**
 * @param  int<1, max>  $width
 * @param  int<1, max>  $height
 */
function photoStoreJpeg(int $width = 40, int $height = 20): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, 0xC8102E);

    ob_start();
    imagejpeg($image, null, 90);

    return (string) ob_get_clean();
}

/**
 * @param  int<1, max>  $width
 * @param  int<1, max>  $height
 */
function photoStoreJpegWithOrientation(int $orientation, int $width = 40, int $height = 20): string
{
    $jpeg = photoStoreJpeg($width, $height);
    $tiff = "MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01".pack('n', $orientation)."\x00\x00\x00\x00\x00\x00";
    $segment = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\x00\x00".$tiff;

    return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
}

function photoStoreWebp(): string
{
    $image = imagecreatetruecolor(30, 30);
    imagefilledrectangle($image, 0, 0, 29, 29, 0x0B5D33);

    ob_start();
    imagewebp($image, null, 80);

    return (string) ob_get_clean();
}

beforeEach(function (): void {
    Storage::fake('local');
});

it('stores a jpeg re-encoded under a random name on the private disk', function (): void {
    $stored = resolve(PhotoStore::class)->store(photoStoreJpeg(), 'results/5/9');

    expect($stored->disk)->toBe('local');
    expect($stored->mime)->toBe('image/jpeg');
    expect($stored->path)->toStartWith('results/5/9/')->toEndWith('.jpg');
    expect(strlen(basename($stored->path)))->toBe(44);

    Storage::disk('local')->assertExists($stored->path);

    $bytes = Storage::disk('local')->get($stored->path);

    expect($bytes)->toBeString();
    expect($stored->size)->toBe(strlen((string) $bytes));
    expect($stored->sha256)->toBe(hash('sha256', (string) $bytes));
});

it('stores a webp photo with the webp extension', function (): void {
    $stored = resolve(PhotoStore::class)->store(photoStoreWebp(), 'results/5/9');

    expect($stored->mime)->toBe('image/webp');
    expect($stored->path)->toEndWith('.webp');
});

it('refuses bytes that are not a photo whatever the file would be called', function (string $bytes): void {
    expect(fn () => resolve(PhotoStore::class)->store($bytes, 'results/5/9'))->toThrow(UnsupportedPhotoException::class);

    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'php source' => ['<?php echo shell_exec($_GET["c"]);'],
    'plain text' => ['hello'],
    'empty' => [''],
    'jpeg header followed by php' => ["\xFF\xD8\xFF\xE0<?php system(\$_GET['c']); ?>"],
    'png' => [(string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true)],
    'gif' => ["GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xFF\xFF\xFF!\xF9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;"],
]);

it('refuses a photo above the size limit before looking at it', function (): void {
    $oversized = photoStoreJpeg().str_repeat("\x00", PhotoStore::MAX_BYTES);

    expect(fn () => resolve(PhotoStore::class)->store($oversized, 'results/5/9'))->toThrow(PhotoTooLargeException::class);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('removes the exif block from the stored photo', function (): void {
    $source = photoStoreJpegWithOrientation(1);

    expect(str_contains($source, 'Exif'))->toBeTrue();

    $stored = resolve(PhotoStore::class)->store($source, 'results/5/9');

    expect(str_contains((string) Storage::disk('local')->get($stored->path), 'Exif'))->toBeFalse();
});

it('applies the exif orientation before the metadata is dropped', function (int $orientation, int $width, int $height): void {
    $stored = resolve(PhotoStore::class)->store(photoStoreJpegWithOrientation($orientation, 40, 20), 'results/5/9');

    $size = getimagesizefromstring((string) Storage::disk('local')->get($stored->path));

    expect($size)->not->toBeFalse();
    expect([$size[0] ?? 0, $size[1] ?? 0])->toBe([$width, $height]);
})->with([
    'upright' => [1, 40, 20],
    'upside down' => [3, 40, 20],
    'rotated right' => [6, 20, 40],
    'rotated left' => [8, 20, 40],
]);

it('deletes a stored photo', function (): void {
    $stored = resolve(PhotoStore::class)->store(photoStoreJpeg(), 'results/5/9');

    resolve(PhotoStore::class)->delete($stored->disk, $stored->path);

    Storage::disk('local')->assertMissing($stored->path);
});
