<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\DTOs\SegmentInputData;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;

final readonly class SegmentRules
{
    public const string NAME_SEPARATOR = ', ';

    private const int MAX_NAME_LENGTH = 255;

    /**
     * @param  list<SegmentInputData>  $segments
     * @return list<SegmentInputData>
     */
    public function normalized(Event $pageant, array $segments): array
    {
        if ($segments === []) {
            throw InvalidSegmentException::field('segments', 'Add at least one segment.');
        }

        $labels = [];
        $total = 0;
        $normalized = [];

        foreach ($segments as $segment) {
            $label = trim($segment->label);
            $this->assertLabel($pageant, $label, $labels);
            $this->assertWeight($segment->weightHundredths);
            $labels[mb_strtolower($label)] = true;
            $total += $segment->weightHundredths;
            $this->assertCut($pageant, $segment, $segment === $segments[array_key_last($segments)]);
            $normalized[] = new SegmentInputData($segment->id, $label, $segment->weightHundredths, $segment->isJudged, $segment->cutSize);
        }

        if ($total !== WeightFormat::TOTAL_HUNDREDTHS) {
            throw InvalidSegmentException::weightsDoNotTotal(rtrim(rtrim(WeightFormat::toDecimal($total), '0'), '.'));
        }

        return $normalized;
    }

    public function name(Event $pageant, string $label): string
    {
        return $pageant->name.self::NAME_SEPARATOR.$label;
    }

    public function label(Event $pageant, Event $segment): string
    {
        $prefix = $pageant->name.self::NAME_SEPARATOR;

        return str_starts_with($segment->name, $prefix) ? mb_substr($segment->name, mb_strlen($prefix)) : $segment->name;
    }

    public function assertShape(Event $event, bool $hasSegments): void
    {
        if ($event->isSegment() && $event->is_pageant) {
            throw InvalidSegmentException::field('is_pageant', 'A segment cannot be a pageant. Segments go one level deep.');
        }

        if ($event->isSegment() && ! $event->is_scored) {
            throw InvalidSegmentException::field('is_scored', 'A segment is scored, so its score can count toward its pageant.');
        }

        if (! $event->is_pageant) {
            if ($hasSegments) {
                throw InvalidSegmentException::field('is_pageant', 'This event still has segments. Remove them before turning off Pageant.');
            }

            return;
        }

        if ($event->is_judged || $event->competition_format->isGenerated()) {
            throw InvalidSegmentException::field('is_pageant', 'A pageant is not judged itself and uses Final ranking only. Its segments are judged.');
        }
    }

    /**
     * @param  array<string, true>  $labels
     */
    private function assertLabel(Event $pageant, string $label, array $labels): void
    {
        if ($label === '' || mb_strlen($this->name($pageant, $label)) > self::MAX_NAME_LENGTH) {
            throw InvalidSegmentException::field('segments', 'Each segment needs a name, and the pageant name plus the segment name must be at most 255 characters.');
        }

        if (isset($labels[mb_strtolower($label)])) {
            throw InvalidSegmentException::field('segments', "The segment name {$label} is used twice.");
        }
    }

    private function assertCut(Event $pageant, SegmentInputData $segment, bool $isLast): void
    {
        if ($segment->cutSize === null) {
            return;
        }

        if ($isLast) {
            throw InvalidSegmentException::field('segments', 'The last segment cannot cut the field, because no segment follows it.');
        }

        $entries = $pageant->entries()->count();

        if ($segment->cutSize < 1 || $segment->cutSize > $entries) {
            throw InvalidSegmentException::field('segments', 'A cut keeps from 1 candidate up to the '.$entries.' candidates of the pageant.');
        }
    }

    private function assertWeight(int $weightHundredths): void
    {
        if ($weightHundredths < WeightFormat::MIN_HUNDREDTHS || $weightHundredths > WeightFormat::TOTAL_HUNDREDTHS) {
            throw InvalidSegmentException::field('segments', 'Each segment weight must be from 0.01 to 100.');
        }
    }
}
