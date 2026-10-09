<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Features\Editions\Contracts\TieBreakParameterOptions;
use Database\Factories\EditionFactory;

final readonly class TieBreakScene
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $secondEventId,
        public int $categoryId,
        public int $secondCategoryId,
        public int $otherEditionId,
        public int $otherEventId,
    ) {}

    public static function build(): self
    {
        $edition = EditionFactory::new()->createOne();
        $other = EditionFactory::new()->createOne();

        $scene = new self(
            editionId: $edition->id,
            eventId: EventRows::event($edition->id, 'Basketball'),
            secondEventId: EventRows::event($edition->id, 'Volleyball'),
            categoryId: EventRows::category(),
            secondCategoryId: EventRows::category(),
            otherEditionId: $other->id,
            otherEventId: EventRows::event($other->id, 'Basketball'),
        );

        app()->instance(TieBreakParameterOptions::class, $scene->options());

        return $scene;
    }

    public function options(): TieBreakParameterOptions
    {
        return new FakeTieBreakParameterOptions(
            [
                $this->editionId => [$this->eventId => 'Basketball', $this->secondEventId => 'Volleyball'],
                $this->otherEditionId => [$this->otherEventId => 'Basketball'],
            ],
            [$this->categoryId => 'Sports', $this->secondCategoryId => 'Academics'],
        );
    }
}
