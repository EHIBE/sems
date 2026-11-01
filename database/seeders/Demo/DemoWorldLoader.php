<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Department;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use RuntimeException;

final readonly class DemoWorldLoader
{
    public function load(Edition $edition): DemoWorld
    {
        $cast = DemoAccounts::load();
        $codes = Department::query()->pluck('code', 'id');
        $events = [];

        foreach (DemoScenario::events() as $spec) {
            $event = Event::query()->where('edition_id', $edition->id)->where('name', $spec->name)->first();

            if (! $event instanceof Event) {
                throw new RuntimeException('The demo event '.$spec->name.' is missing from the demo edition.');
            }

            $events[$spec->name] = new DemoEventRecord(
                $spec,
                $event->id,
                $this->entryIds($event->id, $codes->all()),
                $this->volunteer($event->id) ?? $cast->volunteerFor($spec->index),
                $this->roundIds($event->id, RoundKind::Informational),
                $this->roundIds($event->id, RoundKind::Judged)[DemoSchedule::JUDGED_ROUND_NAME] ?? null,
                $this->judges($event->id),
            );
        }

        return new DemoWorld($edition->id, $cast, new DemoCalendar(CarbonImmutable::parse($edition->starts_on->toDateString(), DemoCalendar::TIMEZONE)), $events);
    }

    /**
     * @param  array<int|string, mixed>  $codes
     * @return array<string, int>
     */
    private function entryIds(int $eventId, array $codes): array
    {
        $ids = [];

        foreach (EventEntry::query()->where('event_id', $eventId)->get(['id', 'department_id']) as $entry) {
            $code = $codes[$entry->department_id] ?? null;

            if (is_string($code)) {
                $ids[$code] = $entry->id;
            }
        }

        return $ids;
    }

    private function volunteer(int $eventId): ?ActorData
    {
        $userId = VolunteerAssignment::query()->where('event_id', $eventId)->where('is_primary', true)->value('user_id');
        $user = is_int($userId) ? User::query()->find($userId) : null;

        return $user instanceof User ? $user->toActorData() : null;
    }

    /**
     * @return array<string, int>
     */
    private function roundIds(int $eventId, RoundKind $kind): array
    {
        $ids = [];

        foreach (Round::query()->where('event_id', $eventId)->where('kind', $kind)->orderBy('sequence')->get(['id', 'name']) as $round) {
            $ids[$round->name] = $round->id;
        }

        return $ids;
    }

    /**
     * @return list<DemoJudge>
     */
    private function judges(int $eventId): array
    {
        $setupId = JudgingSetup::query()->where('event_id', $eventId)->value('id');

        if (! is_int($setupId)) {
            return [];
        }

        $judgeIds = JudgeAssignment::query()->where('judging_setup_id', $setupId)->whereNull('removed_at')->orderBy('id')->pluck('judge_id')->all();
        $judges = [];

        foreach (Judge::query()->whereIn('id', $judgeIds)->orderBy('handle')->get(['id', 'handle']) as $judge) {
            $judges[] = new DemoJudge($judge->id, $judge->handle);
        }

        return $judges;
    }
}
