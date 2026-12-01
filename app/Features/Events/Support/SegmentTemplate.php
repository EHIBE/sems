<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

final class SegmentTemplate
{
    /**
     * @return list<array{label: string, weight: string, is_judged: bool}>
     */
    public static function hiyas2026(): array
    {
        return [
            ['label' => 'Hiyas on the Go', 'weight' => '1.20', 'is_judged' => false],
            ['label' => 'Closed-Door Interview', 'weight' => '4.20', 'is_judged' => true],
            ['label' => 'Advocacy Campaign Video', 'weight' => '2.40', 'is_judged' => true],
            ['label' => 'Talent', 'weight' => '4.20', 'is_judged' => true],
            ['label' => 'Advocacy Campaign Speech', 'weight' => '6.00', 'is_judged' => true],
            ['label' => 'Production Number', 'weight' => '4.00', 'is_judged' => true],
            ['label' => 'Sports Attire', 'weight' => '4.00', 'is_judged' => true],
            ['label' => 'Festival Attire', 'weight' => '6.00', 'is_judged' => true],
            ['label' => 'Evening Gown and Formal Wear', 'weight' => '8.00', 'is_judged' => true],
            ['label' => 'Final Q and A', 'weight' => '60.00', 'is_judged' => true],
        ];
    }
}
