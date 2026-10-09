<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\Enums\ResultView;

final class FakeOfficialResults implements OfficialResults
{
    /**
     * @var array<string, array<int, OfficialResultData>>
     */
    private array $byView = [];

    /**
     * @var list<ResultView>
     */
    public array $askedViews = [];

    public function put(ResultView $view, OfficialResultData $result): void
    {
        $this->byView[$view->value][$result->eventId] = $result;
    }

    public function forget(ResultView $view, int $eventId): void
    {
        unset($this->byView[$view->value][$eventId]);
    }

    public function forEvents(array $eventIds, ResultView $view): array
    {
        $this->askedViews[] = $view;

        $results = [];

        foreach ($eventIds as $eventId) {
            $result = $this->byView[$view->value][$eventId] ?? null;

            if ($result instanceof OfficialResultData) {
                $results[$eventId] = $result;
            }
        }

        return $results;
    }
}
