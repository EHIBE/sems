<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Accounts\Actions\StartImpersonationAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Models\User;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\AccountFeedback;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Http\RateLimiters;
use App\Shared\Settings\BrandingLabel;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use STS\FilamentImpersonate\Actions\Impersonate;

final class ViewAsTableAction extends Impersonate
{
    public static function getDefaultName(): string
    {
        return 'viewAs';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('View as')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (): bool => $this->canStart())
            ->disabled(fn (User $record): bool => Gate::denies('impersonate', $record))
            ->tooltip(fn (User $record): ?string => Gate::inspect('impersonate', $record)->message())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedEye)
            ->modalHeading(fn (User $record): string => 'View SEMS as '.$record->name.'?')
            ->modalDescription(fn (User $record): string => $this->description($record))
            ->modalSubmitActionLabel('View as')
            ->backTo(fn (): string => UserResource::getUrl('index'))
            ->redirectTo(fn (User $record): string => StaffPanel::forRole($record->role)?->homeUrl() ?? UserResource::getUrl('index'))
            ->withoutSpa()
            ->action(function (User $record, StartImpersonationAction $start): void {
                $actor = PanelActor::current();

                $this->throttle($actor->id);

                try {
                    $start->execute($actor, new AccountTargetData($record->id));
                } catch (AuthorizationException $authorizationException) {
                    AccountFeedback::failed('You cannot view SEMS as this account', $authorizationException);

                    $this->halt();
                }

                $this->impersonate($record);
            });
    }

    private function canStart(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->canImpersonate();
    }

    private function description(User $record): string
    {
        $panel = StaffPanel::forRole($record->role)?->label() ?? 'their';

        return 'You will see the '.$panel.' panel exactly as '.$record->name.' ('.BrandingLabel::role($record->role).') sees it. '
            .'Everything you do is recorded as this account, with you as the impersonator. Use Return in the banner to come back.';
    }

    private function throttle(?int $actorId): void
    {
        $key = RateLimiters::IMPERSONATION.':'.$actorId;

        if (RateLimiter::tooManyAttempts($key, RateLimiters::IMPERSONATION_PER_MINUTE)) {
            Notification::make()->danger()->title('Too many view as starts')->body('Wait a minute, then try again.')->send();

            $this->halt();
        }

        RateLimiter::hit($key);
    }
}
