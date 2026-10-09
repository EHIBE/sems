<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages;

use App\Features\Accounts\Filament\Jpg\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
