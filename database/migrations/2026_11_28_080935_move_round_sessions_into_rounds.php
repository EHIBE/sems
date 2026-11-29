<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('rounds')->orderBy('id')->get(['id', 'event_id', 'name', 'kind']) as $round) {
                $sessions = DB::table('event_sessions')
                    ->where('event_id', $round->event_id)
                    ->where('label', $round->name)
                    ->whereNull('deleted_at')
                    ->get(['id', 'venue_id', 'starts_at', 'ends_at', 'day_number']);

                if ($sessions->count() !== 1) {
                    continue;
                }

                $session = $sessions->sole();
                $entryIds = DB::table('event_session_entries')->where('event_session_id', $session->id)->orderBy('id')->pluck('event_entry_id')->all();
                $isMatch = $round->kind !== 'judged' && count($entryIds) === 2;

                DB::table('rounds')->where('id', $round->id)->update([
                    'format' => $isMatch ? 'match' : 'ranked',
                    'venue_id' => $session->venue_id,
                    'starts_at' => $session->starts_at,
                    'ends_at' => $session->ends_at,
                    'day_number' => $session->day_number,
                ]);

                if ($isMatch) {
                    foreach (array_values($entryIds) as $index => $entryId) {
                        DB::table('round_sides')->insert([
                            'round_id' => $round->id,
                            'side' => $index + 1,
                            'event_entry_id' => $entryId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                DB::table('event_sessions')->where('id', $session->id)->update(['deleted_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $rounds = DB::table('rounds')->whereNotNull('starts_at')->orderBy('id')->get(['id', 'event_id', 'name', 'venue_id', 'starts_at', 'ends_at', 'day_number']);

            foreach ($rounds as $round) {
                $restored = DB::table('event_sessions')
                    ->where('event_id', $round->event_id)
                    ->where('label', $round->name)
                    ->whereNotNull('deleted_at')
                    ->orderByDesc('id')
                    ->limit(1)
                    ->update([
                        'deleted_at' => null,
                        'venue_id' => $round->venue_id,
                        'starts_at' => $round->starts_at,
                        'ends_at' => $round->ends_at,
                        'day_number' => $round->day_number,
                    ]);

                if ($restored === 0) {
                    $this->recreateSession($round);
                }
            }

            DB::table('round_sides')->delete();
            DB::table('rounds')->update(['format' => 'ranked', 'venue_id' => null, 'starts_at' => null, 'ends_at' => null, 'day_number' => null]);
        });
    }

    private function recreateSession(stdClass $round): void
    {
        $sessionId = DB::table('event_sessions')->insertGetId([
            'event_id' => $round->event_id,
            'venue_id' => $round->venue_id,
            'starts_at' => $round->starts_at,
            'ends_at' => $round->ends_at,
            'label' => $round->name,
            'day_number' => $round->day_number,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $entryIds = DB::table('round_sides')->where('round_id', $round->id)->whereNotNull('event_entry_id')->orderBy('side')->pluck('event_entry_id');

        foreach ($entryIds as $entryId) {
            DB::table('event_session_entries')->insert([
                'event_session_id' => $sessionId,
                'event_entry_id' => $entryId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
