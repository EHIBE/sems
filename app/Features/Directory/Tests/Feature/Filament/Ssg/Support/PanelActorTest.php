<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('describes the signed-in panel user as the actor', function (): void {
    $user = User::factory()->ssgOfficer()->create(['name' => 'Sam Officer']);
    actingAs($user);

    $actor = PanelActor::current();

    expect($actor->kind)->toBe(ActorKind::User)
        ->and($actor->id)->toBe($user->id)
        ->and($actor->role)->toBe(Role::SsgOfficer)
        ->and($actor->name)->toBe('Sam Officer');
});

it('refuses to describe a visitor who is not signed in', function (): void {
    expect(fn (): ActorData => PanelActor::current())->toThrow(AuthenticationException::class);
});
