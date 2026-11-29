<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Team;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Scoring\Models\Round;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use RuntimeException;

final readonly class DemoWorldLoader
{
    public function load(Edition $edition): DemoWorld
    {
        $cast = DemoAccounts::load();
        $codes = Team::query()->pluck('code', 'id');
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
                $this->roundIds($event->id),
                $this->judges($event->id),
                $this->roundVolunteers($event->id),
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

        foreach (EventEntry::query()->where('event_id', $eventId)->get(['id', 'team_id']) as $entry) {
            $code = $codes[$entry->team_id] ?? null;

            if (is_string($code)) {
                $ids[$code] = $entry->id;
            }
        }

        return $ids;
    }

    private function volunteer(int $eventId): ?ActorData
    {
        $userId = VolunteerAssignment::query()->where('event_id', $eventId)->whereNull('round_id')->where('is_primary', true)->value('user_id');
        $user = is_int($userId) ? User::query()->find($userId) : null;

        return $user instanceof User ? $user->toActorData() : null;
    }

    /**
     * @return array<int, ActorData> The primary volunteer of each round, keyed by round id
     */
    private function roundVolunteers(int $eventId): array
    {
        $assignments = VolunteerAssignment::query()
            ->where('event_id', $eventId)
            ->whereNotNull('round_id')
            ->where('is_primary', true)
            ->get(['id', 'event_id', 'round_id', 'user_id']);
        $users = User::query()->whereKey($assignments->pluck('user_id')->all())->get()->keyBy('id');
        $volunteers = [];

        foreach ($assignments as $assignment) {
            $user = $users->get($assignment->user_id);

            if ($assignment->round_id !== null && $user instanceof User) {
                $volunteers[$assignment->round_id] = $user->toActorData();
            }
        }

        return $volunteers;
    }

    /**
     * @return array<string, int>
     */
    private function roundIds(int $eventId): array
    {
        $ids = [];

        foreach (Round::query()->where('event_id', $eventId)->orderBy('sequence')->get(['id', 'name']) as $round) {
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
