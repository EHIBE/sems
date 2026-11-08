<?php

declare(strict_types=1);

namespace App\Features\Judging\Filament\Support;

use App\Features\Judging\DTOs\IssuedPinData;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

final class PinCard
{
    public const string NAME = 'pinCard';

    public static function action(): Action
    {
        return Action::make(self::NAME)
            ->modalHeading('Judge PIN card')
            ->modalDescription('The PIN is shown only now. Print the card or copy the PIN before you close this window.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions([
                Action::make('printPinCard')
                    ->label('Print card')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->alpineClickHandler('window.print()'),
            ])
            ->schema(fn (array $arguments): array => self::components($arguments));
    }

    /**
     * @return array<string, string|null>
     */
    public static function arguments(IssuedPinData $issued): array
    {
        return [
            'event' => $issued->eventName,
            'handle' => $issued->handle,
            'name' => $issued->name,
            'affiliation' => $issued->affiliation,
            'pin' => $issued->pin,
            'sign_in' => self::signInWindow($issued),
        ];
    }

    private static function signInWindow(IssuedPinData $issued): string
    {
        $until = $issued->signInUntil->setTimezone(config()->string('sems.display_timezone'))->format('d M Y, h:i A');

        return $issued->signInEnded
            ? "Sign-in for this event ended on {$until}. This PIN cannot sign in."
            : "Sign-in works until {$until}.";
    }

    /**
     * @param  array<mixed, mixed>  $arguments
     * @return array<int, Section>
     */
    private static function components(array $arguments): array
    {
        $text = static function (string $key) use ($arguments): string {
            $value = $arguments[$key] ?? null;

            return is_string($value) ? $value : '';
        };
        $affiliation = $text('affiliation');

        return [
            Section::make($text('event'))
                ->description('Judge PIN card')
                ->schema([
                    Text::make($text('name'))->size(TextSize::Large)->weight(FontWeight::Bold),
                    Text::make('Handle: '.$text('handle')),
                    Text::make($affiliation === '' ? 'No affiliation on record' : $affiliation),
                    Text::make($text('pin'))->size(TextSize::Large)->weight(FontWeight::ExtraBold)->fontFamily(FontFamily::Mono)->copyable(),
                    Text::make($text('sign_in')),
                ]),
        ];
    }
}
