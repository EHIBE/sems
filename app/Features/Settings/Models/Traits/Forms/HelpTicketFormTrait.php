<?php

declare(strict_types=1);

namespace App\Features\Settings\Models\Traits\Forms;

use App\Features\Settings\Models\HelpTicket;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

trait HelpTicketFormTrait
{
    /**
     * @return array<int, Component>
     */
    public static function getForm(): array
    {
        return [
            TextInput::make('subject')
                ->label('Subject')
                ->placeholder('I cannot open the standings page')
                ->required()
                ->trim()
                ->maxLength(HelpTicket::SUBJECT_MAX_LENGTH),
            Textarea::make('message')
                ->label('What do you need help with?')
                ->required()
                ->rows(5)
                ->maxLength(HelpTicket::MESSAGE_MAX_LENGTH),
        ];
    }

    /**
     * @return array<int, Component>
     */
    public static function getReplyForm(): array
    {
        return [
            Textarea::make('reply')
                ->label('Reply')
                ->required()
                ->rows(5)
                ->maxLength(HelpTicket::MESSAGE_MAX_LENGTH),
        ];
    }
}
