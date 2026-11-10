<?php

declare(strict_types=1);

namespace App\Filament\Components\Panel;

final readonly class PanelAccent
{
    public function __construct(
        public string $accent,
        public string $ink,
        public string $darkInk,
        public string $darkTint,
    ) {}

    public function variables(): string
    {
        return ':root{--sems-accent:'.$this->accent.';--sems-accent-ink:'.$this->ink.';--sems-accent-dark-tint:'.$this->darkTint.'}'
            .'.dark{--sems-accent-ink:'.$this->darkInk.'}';
    }
}
