<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Http\Middleware\EndFailedImpersonation;
use Illuminate\Support\Facades\DB;
use STS\FilamentImpersonate\ImpersonateManager;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('signs the session out and audits it when the super admin cannot be restored', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    resolve(ImpersonateManager::class)->enter($superAdmin, $tabulator, 'web');
    $superAdmin->delete();

    get(route('filament-impersonate.leave'))->assertRedirect(route('filament.admin.auth.login'));

    $row = DB::table('audit_log')->where('action', 'account.impersonation_ended')->sole();

    expect(auth()->guest())->toBeTrue()
        ->and($row->actor_id)->toBe($tabulator->id)
        ->and($row->impersonator_id)->toBe($superAdmin->id)
        ->and($row->reason)->toBe(EndFailedImpersonation::REASON);
});

it('leaves a normal return alone', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    actingAs($superAdmin);
    resolve(ImpersonateManager::class)->enter($superAdmin, User::factory()->tabulator()->create(), 'web');

    get(route('filament-impersonate.leave'))->assertRedirect();

    expect(auth()->id())->toBe($superAdmin->id)
        ->and(DB::table('audit_log')->where('reason', EndFailedImpersonation::REASON)->count())->toBe(0);
});

it('sends a visitor who is not impersonating away without touching the session', function (): void {
    $tabulator = User::factory()->tabulator()->create();
    actingAs($tabulator);

    get(route('filament-impersonate.leave'))->assertRedirect('/');

    expect(auth()->id())->toBe($tabulator->id);
});
