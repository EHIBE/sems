<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository;

final readonly class DisplayTime
{
    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(private Repository $config) {}

    public function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }

    public function format(CarbonImmutable $moment): string
    {
        return $moment->setTimezone($this->timezone())->format('j M Y H:i');
    }

    public function ago(CarbonImmutable $moment, CarbonImmutable $now): string
    {
        return $moment->diffForHumans([
            'other' => $now,
            'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            'parts' => 1,
        ]);
    }
}
