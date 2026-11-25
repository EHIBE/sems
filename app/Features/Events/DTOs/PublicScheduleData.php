<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class PublicScheduleData
{
    /**
     * @param  list<EntryData>  $teams
     * @param  list<PublicSessionData>  $sessions
     */
    public function __construct(
        public string $editionName,
        public int $editionYear,
        public bool $isFinal,
        public array $teams,
        public array $sessions,
    ) {}

    /**
     * @return array{edition: array{name: string, year: int, final: bool}, teams: list<array{code: string, name: string, squad_name: string, colors: array{fill: string|null, text: string|null, outline: string|null}, logo: string|null}>, sessions: list<array{starts_at: string, ends_at: string|null, label: string|null, day: float|null, venue: string|null, event: string, category: string, scored: bool, teams: list<string>, matchup: bool, rescheduled_at: string|null}>}
     */
    public function toArray(): array
    {
        return [
            'edition' => ['name' => $this->editionName, 'year' => $this->editionYear, 'final' => $this->isFinal],
            'teams' => array_map(static fn (EntryData $team): array => [
                'code' => $team->teamCode,
                'name' => $team->teamName,
                'squad_name' => $team->squadName,
                'colors' => ['fill' => $team->colorFill, 'text' => $team->colorText, 'outline' => $team->colorOutline],
                'logo' => $team->logoUrl,
            ], $this->teams),
            'sessions' => array_map(static fn (PublicSessionData $session): array => $session->toArray(), $this->sessions),
        ];
    }
}
