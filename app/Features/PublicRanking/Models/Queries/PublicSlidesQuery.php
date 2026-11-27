<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Queries;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Models\Slide;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class PublicSlidesQuery
{
    public function __construct(private UrlGenerator $urls) {}

    /**
     * @return list<array{kind: string, image_url: string|null, image_alt: string|null, duration_ms: int}>
     */
    public function active(): array
    {
        $slides = Slide::query()
            ->select(['id', 'kind', 'image_path', 'image_alt', 'duration_seconds'])
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return array_values($slides->map(fn (Slide $slide): array => [
            'kind' => $slide->kind->value,
            'image_url' => $slide->image_path === null ? null : $this->urls->route(SlideData::IMAGE_ROUTE, ['file' => basename($slide->image_path)]),
            'image_alt' => $slide->image_alt,
            'duration_ms' => $slide->durationSeconds() * 1000,
        ])->all());
    }

    public function isShown(string $path): bool
    {
        return Slide::query()->where('image_path', $path)->where('is_active', true)->exists();
    }
}
