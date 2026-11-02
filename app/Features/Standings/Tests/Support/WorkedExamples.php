<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\DTOs\StandingEventInput;

final class WorkedExamples
{
    public const int BASKETBALL = 1;

    public const int LAST_EVENT = 4;

    public const int SPORTS = 1;

    public const int ACADEMIC = 2;

    public const int SOCIO_CULTURAL = 3;

    public const int HIYAS = 4;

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
     * Example H: Sports runs on a 50,000 point scale and Academic on a 20,000 point scale. Socio-Cultural ends in a tie
     * for first and Hiyas has no result yet. CHS scores nothing anywhere
     *
     * @return array<int, StandingEventInput>
     */
    public static function exampleH(): array
    {
        return [
            Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], Scene::points(50000, 30000, 20000, 10000, 0), 'Sports', self::SPORTS, 'Sports'),
            Scene::event(2, [Scene::CEAT => 1, Scene::CEAS => 2, Scene::BC => 3, Scene::SHS => 4, Scene::CHS => 5], Scene::points(20000, 12000, 5000, 3000, 0), 'Academic', self::ACADEMIC, 'Academic'),
            Scene::event(3, [Scene::CEAS => 1, Scene::SHS => 1, Scene::BC => 3, Scene::CEAT => 4, Scene::CHS => 5], Scene::points(800, 800, 400, 0, 0), 'Socio-Cultural', self::SOCIO_CULTURAL, 'Socio-Cultural'),
        ];
    }

    /**
     * @return array<int, array{0: string, 1: int}>
     */
    public static function weights(int $sports, int $academic, int $socioCultural, int $hiyas): array
    {
        return [
            self::SPORTS => ['Sports', $sports],
            self::ACADEMIC => ['Academic', $academic],
            self::SOCIO_CULTURAL => ['Socio-Cultural', $socioCultural],
            self::HIYAS => ['Hiyas', $hiyas],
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
