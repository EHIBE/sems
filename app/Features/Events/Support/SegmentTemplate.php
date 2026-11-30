<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

final class SegmentTemplate
{
    /**
     * @return list<array{label: string, weight: string}>
     */
    public static function hiyas2026(): array
    {
        return [
            ['label' => 'Hiyas on the Go', 'weight' => '1.20'],
            ['label' => 'Closed-Door Interview', 'weight' => '4.20'],
            ['label' => 'Advocacy Campaign Video', 'weight' => '2.40'],
            ['label' => 'Talent', 'weight' => '4.20'],
            ['label' => 'Advocacy Campaign Speech', 'weight' => '6.00'],
            ['label' => 'Production Number', 'weight' => '4.00'],
            ['label' => 'Sports Attire', 'weight' => '4.00'],
            ['label' => 'Festival Attire', 'weight' => '6.00'],
            ['label' => 'Evening Gown and Formal Wear', 'weight' => '8.00'],
            ['label' => 'Final Q and A', 'weight' => '60.00'],
        ];
    }
}
