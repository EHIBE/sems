<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Livewire\Livewire;
use Tests\Spikes\Support\ProbeTable;
use Tests\Spikes\Support\SpikeProbe;

it('injects a container class into a Filament table action closure without app()', function (): void {
    $probe = new SpikeProbe;
    app()->instance(SpikeProbe::class, $probe);
    $user = User::factory()->create();

    Livewire::test(ProbeTable::class)->callTableAction('probe', $user);

    expect($probe->calls)->toBe([$user->id]);
});
