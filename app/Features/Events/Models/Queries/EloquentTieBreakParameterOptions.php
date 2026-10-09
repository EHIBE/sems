<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Events\Models\Event;

final readonly class EloquentTieBreakParameterOptions implements TieBreakParameterOptions
{
    public function __construct(private CategoryList $categories) {}

    public function events(int $editionId): array
    {
        $names = [];

        $events = Event::query()
            ->where('edition_id', $editionId)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);

        foreach ($events as $event) {
            $names[$event->id] = $event->name;
        }

        return $names;
    }

    public function categories(): array
    {
        $names = [];

        foreach ($this->categories->all() as $category) {
            $names[$category->id] = $category->name;
        }

        return $names;
    }

    public function eventBelongsToEdition(int $eventId, int $editionId): bool
    {
        return Event::query()
            ->whereKey($eventId)
            ->where('edition_id', $editionId)
            ->exists();
    }

    public function categoryExists(int $categoryId): bool
    {
        return $this->categories->exists($categoryId);
    }
}
