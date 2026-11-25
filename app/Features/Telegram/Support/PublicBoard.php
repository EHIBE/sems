<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\PublicRanking\Actions\ShowPublishedSnapshotAction;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\Telegram\DTOs\BoardData;
use App\Features\Telegram\DTOs\BoardResult;
use App\Features\Telegram\DTOs\BoardStanding;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class PublicBoard
{
    public function __construct(private ShowPublishedSnapshotAction $snapshots) {}

    public function current(): ?BoardData
    {
        $snapshot = $this->snapshots->execute();

        return $snapshot instanceof PublishedSnapshotData ? $this->board($snapshot) : null;
    }

    private function board(PublishedSnapshotData $snapshot): BoardData
    {
        $payload = $snapshot->payload;
        $edition = $this->map($payload['edition'] ?? null);
        $curtain = $this->map($payload['curtain'] ?? null);

        return new BoardData(
            version: $snapshot->version,
            editionName: $this->text($edition['name'] ?? null),
            generatedAt: $this->moment($payload['generated_at'] ?? null) ?? CarbonImmutable::createFromTimestamp(0),
            isFinal: ($payload['final'] ?? false) === true,
            standings: $curtain === [] ? $this->standings($payload['standings'] ?? null) : [],
            recent: $this->recent($payload['recent'] ?? null),
            curtainHeadline: $curtain === [] ? null : $this->text($curtain['headline'] ?? null),
            curtainMessage: $curtain === [] || $this->text($curtain['message'] ?? null) === '' ? null : $this->text($curtain['message'] ?? null),
            revealAt: $this->moment($curtain['reveal_at'] ?? null),
        );
    }

    /**
     * @return list<BoardStanding>
     */
    private function standings(mixed $rows): array
    {
        $standings = [];

        foreach ($this->list($rows) as $row) {
            $team = $this->map($row['team'] ?? null);
            $code = $this->text($team['code'] ?? null);

            if ($code === '') {
                continue;
            }

            $standings[] = new BoardStanding(
                rank: $this->integer($row['rank'] ?? null),
                code: $code,
                name: $this->text($team['name'] ?? null),
                points: $this->number($row['points'] ?? null) ?? 0.0,
                scorePercent: $this->number($row['score_percent'] ?? null),
                gold: $this->integer($row['gold'] ?? null),
                silver: $this->integer($row['silver'] ?? null),
                bronze: $this->integer($row['bronze'] ?? null),
                eventsCounted: $this->integer($row['events_counted'] ?? null),
                isTied: ($row['tied'] ?? false) === true,
            );
        }

        return $standings;
    }

    /**
     * @return list<BoardResult>
     */
    private function recent(mixed $rows): array
    {
        $results = [];

        foreach ($this->list($rows) as $row) {
            $releasedAt = $this->moment($row['released_at'] ?? null);
            $event = $this->text($row['event'] ?? null);

            if ($event === '' || ! $releasedAt instanceof CarbonImmutable) {
                continue;
            }

            $ranks = [];

            foreach ($this->list($row['ranks'] ?? null) as $rank) {
                $ranks[] = ['rank' => $this->integer($rank['rank'] ?? null), 'code' => $this->text($rank['code'] ?? null)];
            }

            $results[] = new BoardResult($event, $this->text($row['category'] ?? null), $ranks, $releasedAt, ($row['corrected'] ?? false) === true);
        }

        return $results;
    }

    /**
     * @return list<array<mixed>>
     */
    private function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    /**
     * @return array<mixed>
     */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function integer(mixed $value): int
    {
        return is_int($value) ? $value : 0;
    }

    private function number(mixed $value): ?float
    {
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    private function moment(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
