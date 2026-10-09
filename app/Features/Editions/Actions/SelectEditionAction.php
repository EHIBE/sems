<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Features\Editions\Support\EditionSession;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Session\Session;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class SelectEditionAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private Session $session,
    ) {}

    public function execute(ActorData $actor, ?int $editionId): void
    {
        $this->authorizer->authorizeEdition($actor, 'select', $editionId);

        if ($editionId === null) {
            $this->session->forget(EditionSession::KEY);

            return;
        }

        if (! Edition::query()->whereKey($editionId)->exists()) {
            throw EditionNotFoundException::for($editionId);
        }

        $this->session->put(EditionSession::KEY, $editionId);
    }
}
