<?php

declare(strict_types=1);

namespace App\Shared\Filament;

final readonly class PanelAccent
{
    public function __construct(
        public string $accent,
        public string $ink,
        public string $onDark,
    ) {}

    public function variables(): string
    {
        return ':root{--sems-accent:'.$this->accent.';--sems-accent-ink:'.$this->ink.';--sems-accent-on-dark:'.$this->onDark.'}'
            .'.dark{--sems-accent-ink:'.$this->onDark.'}';
    }
}
