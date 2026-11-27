<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Api\Controllers;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Models\Queries\PublicSlidesQuery;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Symfony\Component\HttpFoundation\Response;

final class ShowSlideImageController
{
    private const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];

    public function __invoke(Filesystems $filesystems, PublicSlidesQuery $slides, string $file): Response
    {
        $type = self::TYPES[pathinfo($file, PATHINFO_EXTENSION)] ?? null;
        $disk = $filesystems->disk(SlideData::DISK);
        $path = SlideData::DIRECTORY.'/'.$file;

        abort_if($type === null || ! $slides->isShown($path) || ! $disk->exists($path), 404);

        return new Response((string) $disk->get($path), 200, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
