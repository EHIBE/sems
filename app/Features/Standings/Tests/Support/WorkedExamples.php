<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\DTOs\StandingEventInput;

final class WorkedExamples
{
    public const int BASKETBALL = 1;

    public const int LAST_EVENT = 4;

    /**
     * @return array<int, StandingEventInput>
     */
    public static function exampleD(): array
    {
        return [
            Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], name: 'EX-A'),
            Scene::event(2, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5], name: 'EX-B'),
            Scene::event(3, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => EntryStatus::Forfeit], name: 'EX-C'),
        ];
    }

    /**
     * @return array<string, array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}>
     */
    public static function exampleDSummary(): array
    {
        return [
            'BC' => Scene::expect(1, 270, gold: 2, silver: 1, events: 3),
            'CEAT' => Scene::expect(2, 260, gold: 1, silver: 2, events: 3),
            'CEAS' => Scene::expect(3, 190, silver: 1, bronze: 2, events: 3),
            'SHS' => Scene::expect(4, 120, events: 3),
            'CHS' => Scene::expect(5, 40, events: 3, forfeits: 1),
        ];
    }

    /**
     * Four events after which BC and CEAT both total 27 points: BC has two golds and CEAT one. In event 1 (Basketball)
     * BC ranks above CEAT. In the last event BC forfeits and CEAT wins.
     *
     * @return array<int, StandingEventInput>
     */
    public static function exampleE(): array
    {
        return [
            Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], name: 'Basketball'),
            Scene::event(2, [Scene::BC => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4, Scene::CEAT => 5]),
            Scene::event(3, [Scene::CEAS => 1, Scene::BC => 2, Scene::CEAT => 2, Scene::SHS => 4, Scene::CHS => 5]),
            Scene::event(4, [Scene::BC => EntryStatus::Forfeit, Scene::CEAT => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4]),
        ];
    }
}
