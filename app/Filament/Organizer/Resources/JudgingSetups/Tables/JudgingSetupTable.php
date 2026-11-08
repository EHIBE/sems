<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Tables;

use App\Features\Judging\Models\JudgingSetup;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class JudgingSetupTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(JudgingSetup::getTableSchema())
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedStar)
            ->emptyStateHeading('No judged events')
            ->emptyStateDescription('A judged event of the current edition appears here once '.BrandingLabel::organizer().' sets it up in the events list.')
            ->recordActions([
                EditAction::make()->label('Set up'),
            ]);
    }
}
