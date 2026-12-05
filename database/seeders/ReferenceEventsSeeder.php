<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\Event;
use App\Shared\Authorization\Role;
use Database\Seeders\Demo\DemoEventSpec;
use Database\Seeders\Demo\DemoScenario;
use Illuminate\Database\Seeder;

final class ReferenceEventsSeeder extends Seeder
{
    public function run(SaveEventAction $saveEvent): void
    {
        $edition = Edition::query()
            ->where('kind', EditionKind::Real->value)
            ->where('status', EditionStatus::Active->value)
            ->first();

        if (! $edition instanceof Edition || Event::withTrashed()->where('edition_id', $edition->id)->exists()) {
            return;
        }

        $organizer = User::query()->where('role', Role::Organizer->value)->where('active', true)->orderBy('id')->first();

        if (! $organizer instanceof User) {
            return;
        }

        $categories = Category::query()->pluck('id', 'slug');

        foreach (DemoScenario::EVENTS as $index => $row) {
            $spec = DemoEventSpec::fromRow($index, $row);
            $categoryId = $categories[$spec->category] ?? null;

            if (! is_int($categoryId)) {
                continue;
            }

            $isJudged = $spec->isJudged() || $spec->isPageant;

            $saveEvent->execute($organizer->toActorData(), new SaveEventData(
                id: null,
                editionId: $edition->id,
                categoryId: $categoryId,
                name: $spec->name,
                scoringFormat: $isJudged ? ScoringFormat::Rubric : ScoringFormat::RankPoints,
                isScored: $spec->isScored,
                isJudged: $isJudged,
                tiePolicy: TiePolicy::Average,
                forfeitPolicy: ForfeitPolicy::CloseGap,
                roundRule: $isJudged ? RoundRule::LastRoundOnly : RoundRule::None,
                releaseDelayOverride: null,
                match: $spec->match,
                isOnePlacePerCollege: $spec->isOnePlacePerCollege,
            ));
        }
    }
}
