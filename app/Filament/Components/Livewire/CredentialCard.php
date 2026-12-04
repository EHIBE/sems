<?php

declare(strict_types=1);

namespace App\Filament\Components\Livewire;

use App\Features\Accounts\Actions\ShowPasswordAction;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Features\Judging\Actions\ShowJudgePinAction;
use App\Features\Judging\DTOs\ShownPinData;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class CredentialCard extends Component
{
    public const string EXPIRED = 'Expired. Reset again to issue a new one.';

    #[Locked]
    public string $kind = '';

    /**
     * @var list<int>
     */
    #[Locked]
    public array $ids = [];

    /**
     * @var list<int>
     */
    #[Locked]
    public array $pinIds = [];

    private ShowPasswordAction $passwords;

    private ShowJudgePinAction $pins;

    private Clock $clock;

    public function boot(ShowPasswordAction $passwords, ShowJudgePinAction $pins, Clock $clock): void
    {
        $this->passwords = $passwords;
        $this->pins = $pins;
        $this->clock = $clock;
    }

    /**
     * @param  array<mixed, mixed>  $ids
     * @param  array<mixed, mixed>  $pinIds
     */
    public function mount(string $kind, array $ids, array $pinIds = []): void
    {
        $this->kind = $kind;
        $this->pinIds = array_values(array_filter($pinIds, is_int(...)));
        $this->ids = array_values(array_filter($ids, is_int(...)));
    }

    public function render(): View
    {
        $actor = PanelActor::current();
        $panelId = Filament::getCurrentPanel()?->getId() ?? '';

        return view('filament.components.credential-card', [
            'cards' => [
                ...array_map(fn (int $id): array => $this->card($actor, $panelId, $id, $this->kind), $this->ids),
                ...array_map(fn (int $id): array => $this->card($actor, $panelId, $id, CredentialKey::PIN), $this->pinIds),
            ],
            'expired' => self::EXPIRED,
            'zone' => DisplayTimezone::name(),
        ]);
    }

    /**
     * @return array{heading: string, lines: list<string>, value: string|null, expires: string, seconds: int}
     */
    private function card(ActorData $actor, string $panelId, int $id, string $kind): array
    {
        try {
            return $kind === CredentialKey::PIN
                ? $this->pinCard($this->pins->execute($actor, $id, $panelId))
                : $this->passwordCard($this->passwords->execute($actor, $id, $panelId));
        } catch (AuthorizationException|ProblemException|ModelNotFoundException) {
            return $this->expiredCard();
        }
    }

    /**
     * @return array{heading: string, lines: list<string>, value: string|null, expires: string, seconds: int}
     */
    private function passwordCard(?VaultedCredentialData $credential): array
    {
        if (! $credential instanceof VaultedCredentialData) {
            return $this->expiredCard();
        }

        return [
            'heading' => 'Username: '.$credential->label,
            'lines' => ['It must be changed at the first sign-in.'],
            'value' => $credential->value,
            'expires' => DisplayTimezone::format($credential->expiresAt, 'j M Y, h:i A'),
            'seconds' => $this->secondsUntil($credential->expiresAt),
        ];
    }

    /**
     * @return array{heading: string, lines: list<string>, value: string|null, expires: string, seconds: int}
     */
    private function pinCard(?ShownPinData $shown): array
    {
        if (! $shown instanceof ShownPinData) {
            return $this->expiredCard();
        }

        $issued = $shown->issued;
        $until = DisplayTimezone::format($issued->signInUntil, 'd M Y, h:i A');

        return [
            'heading' => $issued->eventName,
            'lines' => [
                $issued->name,
                'Handle: '.$issued->handle,
                $issued->affiliation ?? 'No affiliation on record',
                $issued->signInEnded ? "Sign-in for this event ended on {$until}. This PIN cannot sign in." : "Sign-in works until {$until}.",
            ],
            'value' => $issued->pin,
            'expires' => DisplayTimezone::format($shown->expiresAt, 'j M Y, h:i A'),
            'seconds' => $this->secondsUntil($shown->expiresAt),
        ];
    }

    private function secondsUntil(CarbonImmutable $expiresAt): int
    {
        return max(0, (int) $this->clock->now()->diffInSeconds($expiresAt, false));
    }

    /**
     * @return array{heading: string, lines: list<string>, value: string|null, expires: string, seconds: int}
     */
    private function expiredCard(): array
    {
        return ['heading' => '', 'lines' => [], 'value' => null, 'expires' => '', 'seconds' => 0];
    }
}
