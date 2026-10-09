<?php

declare(strict_types=1);

use App\Providers\Filament\FeaturePanelDiscovery;
use Filament\Panel;
use Tests\Fixtures\Features\Alpha\Filament\Coa\Resources\AlphaResource;
use Tests\Fixtures\Features\Beta\Filament\Ssg\Resources\BetaResource;

use function Pest\Laravel\get;

function discoverFixtures(string $panelId, string $panelName): Panel
{
    return FeaturePanelDiscovery::register(
        Panel::make()->id($panelId),
        $panelName,
        base_path('tests/Fixtures/Features'),
        'Tests\\Fixtures\\Features',
    );
}

it('loads only the resources a feature keeps in the folder of that panel', function (): void {
    expect(array_values(discoverFixtures('coa', 'Coa')->getResources()))->toBe([AlphaResource::class])
        ->and(array_values(discoverFixtures('ssg', 'Ssg')->getResources()))->toBe([BetaResource::class]);
});

it('registers nothing for a panel that no feature serves', function (): void {
    expect(discoverFixtures('tvp', 'Tvp')->getResources())->toBe([]);
});

it('boots every real panel on its own path', function (string $path): void {
    get('/'.$path.'/login')->assertOk();
})->with(['jpg', 'ssg', 'coa', 'tvp']);

it('keeps the panel behind its own login and sends guests there', function (string $path): void {
    get('/'.$path)->assertRedirect('/'.$path.'/login');
})->with(['jpg', 'ssg', 'coa', 'tvp']);
