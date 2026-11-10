<?php

declare(strict_types=1);

namespace App\Features\Settings\Api\Controllers;

use App\Shared\Settings\Branding;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Symfony\Component\HttpFoundation\Response;

final class ShowBrandingLogoController
{
    private const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];

    public function __invoke(Filesystems $filesystems, string $file): Response
    {
        $type = self::TYPES[pathinfo($file, PATHINFO_EXTENSION)] ?? null;
        $disk = $filesystems->disk(Branding::DISK);
        $path = 'branding/'.$file;

        abort_if($type === null || ! $disk->exists($path), 404);

        return new Response((string) $disk->get($path), 200, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
