<?php

declare(strict_types=1);

namespace App\Filament\Tests\Support;

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Shared\Authorization\Role;
use Database\Factories\EventEntryFactory;
use Database\Factories\TeamFactory;
use Illuminate\Support\Str;

final class BracketWorld
{
    public const string HOSTILE = '<script>alert(1)</script>';

    private static int $teamCount = 0;

    /**
     * @return array{event: Event, entries: list<EventEntry>}
     */
    public static function event(EditionData $edition, CompetitionFormat $format, int $teams = 4, bool $hostile = false): array
    {
        $event = Event::factory()->forEdition($edition->id)->create([
            'name' => $hostile ? self::HOSTILE : 'Basketball '.Str::lower(Str::random(6)),
            'competition_format' => $format,
        ]);
        $entries = [];

        for ($index = 1; $index <= $teams; $index++) {
            $team = TeamFactory::new()->createOne(['code' => 'T'.++self::$teamCount, 'squad_name' => $hostile && $index === 1 ? self::HOSTILE : 'Squad '.$index, 'color_fill' => '#1a2b3c']);
            $entries[] = EventEntryFactory::new()->forEvent($event->id)->forTeam($team->id)->createOne();
        }

        return ['event' => $event, 'entries' => $entries];
    }

    /**
     * @param  list<EventEntry>  $entries
     */
    public static function build(Event $event, array $entries, bool $withThirdPlace = false): void
    {
        resolve(GenerateBracketAction::class)->execute(
            Support::actor(Role::Organizer),
            new GenerateBracketData($event->id, array_map(static fn (EventEntry $entry): int => $entry->id, $entries), $withThirdPlace),
        );
    }

    /**
     * @return array{rounds: int, sides: int, audit: int}
     */
    public static function counts(): array
    {
        return [
            'rounds' => Round::query()->count(),
            'sides' => RoundSide::query()->count(),
            'audit' => AuditLogEntry::query()->count(),
        ];
    }
}
