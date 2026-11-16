<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Support\EditionSession;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Http\Request;

final readonly class EloquentCurrentEdition implements CurrentEdition
{
    private const array COLUMNS = ['id', 'name', 'year', 'starts_on', 'ends_on', 'status', 'kind', 'release_delay_minutes'];

    public function __construct(
        private Request $request,
        private SettingsReader $settings,
    ) {}

    public function resolve(): ?EditionData
    {
        return $this->selected() ?? $this->activeReal() ?? $this->soleRehearsal();
    }

    public function find(int $editionId): ?EditionData
    {
        return Edition::query()->find($editionId, self::COLUMNS)?->toData();
    }

    public function activeReal(): ?EditionData
    {
        return Edition::query()
            ->where('kind', EditionKind::Real)
            ->where('status', EditionStatus::Active)
            ->first(self::COLUMNS)
            ?->toData();
    }

    public function all(): array
    {
        return Edition::query()
            ->orderByDesc('year')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get(self::COLUMNS)
            ->map(fn (Edition $edition): EditionData => $edition->toData())
            ->all();
    }

    public function publicCandidates(): array
    {
        $closed = [];

        foreach ($this->all() as $edition) {
            if ($edition->isRehearsal()) {
                continue;
            }

            if ($edition->status === EditionStatus::Active) {
                return [$edition];
            }

            if ($edition->status === EditionStatus::Closed) {
                $closed[] = $edition;
            }
        }

        return $closed;
    }

    private function soleRehearsal(): ?EditionData
    {
        if (! $this->settings->boolean(SettingKey::FlagRehearsalVisible)) {
            return null;
        }

        $open = Edition::query()
            ->where('kind', EditionKind::Rehearsal)
            ->where('status', '<>', EditionStatus::Closed)
            ->limit(2)
            ->get(self::COLUMNS);

        return $open->count() === 1 ? $open->first()?->toData() : null;
    }

    private function selected(): ?EditionData
    {
        $editionId = $this->selectedEditionId();

        if ($editionId === null) {
            return null;
        }

        $edition = $this->find($editionId);

        if (! $edition instanceof EditionData || ($edition->isRehearsal() && ! $this->settings->boolean(SettingKey::FlagRehearsalVisible))) {
            return null;
        }

        return $edition;
    }

    private function selectedEditionId(): ?int
    {
        if (! $this->request->hasSession()) {
            return null;
        }

        $user = $this->request->user();

        if (! $user instanceof Actor || ! $user->toActorData()->hasRole(Role::Admin, Role::Organizer)) {
            return null;
        }

        $editionId = $this->request->session()->get(EditionSession::KEY);

        return is_int($editionId) ? $editionId : null;
    }
}
