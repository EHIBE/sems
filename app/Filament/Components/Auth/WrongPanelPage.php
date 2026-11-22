<?php

declare(strict_types=1);

namespace App\Filament\Components\Auth;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Settings\BrandingLabel;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use STS\FilamentImpersonate\ImpersonateManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class WrongPanelPage
{
    public static function render(HttpExceptionInterface $exception, Request $request): ?Response
    {
        $panel = Filament::getCurrentPanel();
        $user = Filament::auth()->user();

        if ($exception->getStatusCode() !== Response::HTTP_FORBIDDEN || $panel === null || ! $user instanceof User) {
            return null;
        }

        $refused = StaffPanel::tryFrom($panel->getId());

        if (! $refused instanceof StaffPanel || ! $request->hasSession() || $request->expectsJson() || $request->hasHeader('X-Livewire') || $user->canAccessPanel($panel)) {
            return null;
        }

        $own = $user->isActive() ? StaffPanel::forRole($user->role) : null;
        $role = BrandingLabel::role($user->role);

        if (! $own instanceof StaffPanel) {
            self::signOut($request);
        }

        return response()->view('errors.wrong-panel', [
            'code' => Response::HTTP_FORBIDDEN,
            'accent' => $refused->accent()->variables(),
            'title' => $refused->label().' panel',
            'from' => self::plate($refused),
            'to' => $own instanceof StaffPanel ? self::plate($own) : null,
            ...self::content($user, $refused, $own, $role),
        ], Response::HTTP_FORBIDDEN);
    }

    /**
     * @return array{heading: string, message: string, primary: array{url: string, label: string}, signOutUrl: string|null}
     */
    private static function content(User $user, StaffPanel $refused, ?StaffPanel $own, string $role): array
    {
        if ($own instanceof StaffPanel) {
            return [
                'heading' => 'This is the '.$refused->label().' panel',
                'message' => 'You are signed in as '.$role.', and this panel belongs to another team. Your work is in the '.$own->label().' panel.',
                'primary' => ['url' => $own->homeUrl(), 'label' => 'Go to the '.$own->label().' panel'],
                'signOutUrl' => route('filament.'.$own->value.'.auth.logout'),
            ];
        }

        if (! $user->isActive()) {
            return [
                'heading' => 'This account is not active',
                'message' => 'This is the '.$refused->label().' panel. Your account was deactivated, so you have been signed out. Ask an administrator if you need access again.',
                'primary' => ['url' => url('/'), 'label' => 'Go to the SEMS home page'],
                'signOutUrl' => null,
            ];
        }

        return [
            'heading' => 'Volunteers use the volunteer app',
            'message' => 'This is the '.$refused->label().' panel. You are signed in as '.$role.', so you have been signed out here. Open the volunteer app to see your assignments.',
            'primary' => ['url' => route('pwa.volunteer'), 'label' => 'Open the volunteer app'],
            'signOutUrl' => null,
        ];
    }

    /**
     * @return array{label: string, logo: string|null}
     */
    private static function plate(StaffPanel $panel): array
    {
        return ['label' => $panel->label(), 'logo' => $panel->logoUrl()];
    }

    private static function signOut(Request $request): void
    {
        $impersonation = resolve(ImpersonateManager::class);

        if ($impersonation->isImpersonating()) {
            $impersonation->leave();
        }

        Filament::auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
