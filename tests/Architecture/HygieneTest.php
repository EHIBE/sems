<?php

declare(strict_types=1);
use App\Shared\Support\Clock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

arch('no debugging helpers are left in the application')
    ->expect(['dd', 'ddd', 'dump', 'var_dump', 'ray'])
    ->not->toBeUsed();

arch('environment values are only read inside config files')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('application code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('pure engines use no database, clock or randomness')
    ->expect([
        'App\\Features\\Scoring\\Actions\\Engines',
        'App\\Features\\Standings\\Actions\\Engines',
        'App\\Features\\Judging\\Actions\\Engines',
        'App\\Features\\PublicRanking\\Actions\\Engines',
    ])
    ->not->toUse([
        'Illuminate\\Support\\Facades',
        'Illuminate\\Database',
        Str::class,
        Illuminate\Support\Carbon::class,
        Carbon::class,
        CarbonImmutable::class,
        Clock::class,
        'now',
        'today',
        'time',
        'microtime',
        'date',
        'rand',
        'mt_rand',
        'random_int',
        'shuffle',
        'array_rand',
        'str_shuffle',
        'uniqid',
        'app',
        'config',
    ]);
