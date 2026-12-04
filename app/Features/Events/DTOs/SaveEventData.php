<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\SideLabels;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Exceptions\EventValidationException;
use Illuminate\Support\Arr;

final readonly class SaveEventData
{
    public function __construct(
        public ?int $id,
        public ?int $editionId,
        public int $categoryId,
        public string $name,
        public ScoringFormat $scoringFormat,
        public bool $isScored,
        public bool $isJudged,
        public TiePolicy $tiePolicy,
        public ForfeitPolicy $forfeitPolicy,
        public RoundRule $roundRule,
        public ?int $releaseDelayOverride,
        public CompetitionFormat $competitionFormat = CompetitionFormat::FinalRankingOnly,
        public bool $isPageant = false,
        public bool $isOpenToPublic = true,
        public bool $releasesResults = true,
        public MatchSettingsData $match = new MatchSettingsData,
        public bool $isOnePlacePerCollege = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null, ?int $editionId = null): self
    {
        return new self(
            id: $id,
            editionId: $editionId,
            categoryId: self::wholeNumber($data, 'category_id') ?? 0,
            name: Arr::string($data, 'name'),
            scoringFormat: ScoringFormat::tryFrom(Arr::string($data, 'scoring_format'))
                ?? throw EventValidationException::field('scoring_format', 'The scoring format is not valid.'),
            isScored: (bool) Arr::get($data, 'is_scored', true),
            isJudged: (bool) Arr::get($data, 'is_judged', false),
            tiePolicy: TiePolicy::tryFrom(Arr::string($data, 'tie_policy'))
                ?? throw EventValidationException::field('tie_policy', 'The tie policy is not valid.'),
            forfeitPolicy: ForfeitPolicy::tryFrom(Arr::string($data, 'forfeit_policy'))
                ?? throw EventValidationException::field('forfeit_policy', 'The forfeit policy is not valid.'),
            roundRule: RoundRule::tryFrom(Arr::string($data, 'round_rule'))
                ?? throw EventValidationException::field('round_rule', 'The round rule is not valid.'),
            releaseDelayOverride: self::wholeNumber($data, 'release_delay_override'),
            competitionFormat: self::competitionFormat(Arr::get($data, 'competition_format', CompetitionFormat::FinalRankingOnly)),
            isPageant: (bool) Arr::get($data, 'is_pageant', false),
            isOpenToPublic: (bool) Arr::get($data, 'is_open_to_public', true),
            releasesResults: (bool) Arr::get($data, 'releases_results', true),
            match: self::matchSettings($data),
            isOnePlacePerCollege: (bool) Arr::get($data, 'one_place_per_college', false),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function matchSettings(array $data): MatchSettingsData
    {
        $rule = Arr::get($data, 'period_winner_rule', PeriodWinnerRule::MostPeriodsWon);
        $labels = Arr::get($data, 'side_labels', SideLabels::HomeAndAway);

        return new MatchSettingsData(
            hasGrandFinalReset: (bool) Arr::get($data, 'has_grand_final_reset', true),
            periodCount: self::wholeNumber($data, 'period_count') ?? 0,
            finalPeriodCount: self::wholeNumber($data, 'final_period_count') ?? 0,
            periodLabel: self::label($data, 'period_label'),
            extraPeriodLabel: self::label($data, 'extra_period_label'),
            periodWinnerRule: $rule instanceof PeriodWinnerRule ? $rule : ((is_string($rule) ? PeriodWinnerRule::tryFrom($rule) : null)
                ?? throw EventValidationException::field('period_winner_rule', 'The period winner rule is not valid.')),
            sideLabels: $labels instanceof SideLabels ? $labels : ((is_string($labels) ? SideLabels::tryFrom($labels) : null)
                ?? throw EventValidationException::field('side_labels', 'The side labels are not valid.')),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function label(array $data, string $key): ?string
    {
        $value = Arr::get($data, $key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private static function competitionFormat(mixed $value): CompetitionFormat
    {
        if ($value instanceof CompetitionFormat) {
            return $value;
        }

        return (is_string($value) ? CompetitionFormat::tryFrom($value) : null)
            ?? throw EventValidationException::field('competition_format', 'The competition format is not valid.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function wholeNumber(array $data, string $key): ?int
    {
        $value = Arr::get($data, $key);

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return null;
    }
}
