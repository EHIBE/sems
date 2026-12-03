<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Schemas;

use App\Features\Judging\Models\JudgingSetup;
use Filament\Schemas\Schema;

final class JudgingSetupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->extraAttributes(['class' => 'sems-roomy-form'])->components(JudgingSetup::getForm());
    }
}
