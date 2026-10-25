<?php

declare(strict_types=1);

namespace App\Providers\Filament;

final readonly class PanelAccent
{
    public function __construct(
        public string $accent,
        public string $ink,
        public string $onDark,
        public string $caption,
        public string $logo,
    ) {}

    public function variables(): string
    {
        return ':root{--sems-accent:'.$this->accent.';--sems-accent-ink:'.$this->ink.';--sems-accent-on-dark:'.$this->onDark.'}';
    }
}
