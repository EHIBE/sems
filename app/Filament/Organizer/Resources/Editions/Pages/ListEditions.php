<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Editions\Pages;

use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Organizer\Resources\Editions\EditionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListEditions extends ListRecords
{
    protected static string $resource = EditionResource::class;

    public function credentialModalAction(): Action
    {
        return CredentialModal::action();
    }

    /**
     * @return array<int, Action|CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            EditionResource::makeCreateRehearsalAction(),
        ];
    }
}
