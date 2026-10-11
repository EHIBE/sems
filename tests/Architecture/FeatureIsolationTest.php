<?php

declare(strict_types=1);

use Tests\Architecture\FeatureMap;

foreach (FeatureMap::features() as $feature) {
    arch("{$feature} only depends on the features the map allows")
        ->expect('App\\Features\\'.$feature)
        ->not->toUse(FeatureMap::forbiddenNamespaces($feature));
}

arch('shared code never depends on a feature')
    ->expect('App\\Shared')
    ->not->toUse('App\\Features');
