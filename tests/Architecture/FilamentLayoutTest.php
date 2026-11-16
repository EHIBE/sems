<?php

declare(strict_types=1);

use App\Shared\Audit\AuditRecorder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Tests\Architecture\FeatureMap;

arch('panel code delegates every write to an action')
    ->expect('App\\Filament')
    ->not->toUse([DB::class, ConnectionInterface::class, AuditRecorder::class]);

foreach (FeatureMap::features() as $feature) {
    arch("{$feature} reaches panel code only from its model traits")
        ->expect('App\\Features\\'.$feature)
        ->not->toUse('App\\Filament')
        ->ignoring(['App\\Features\\'.$feature.'\\Models\\Traits', 'App\\Features\\'.$feature.'\\Tests']);

    arch("{$feature} model traits only build components and never write")
        ->expect('App\\Features\\'.$feature.'\\Models\\Traits')
        ->not->toUse([DB::class, ConnectionInterface::class, AuditRecorder::class, 'App\\Features\\'.$feature.'\\Actions']);
}
