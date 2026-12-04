<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Accounts\DTOs\CredentialKey;
use App\Filament\Components\Livewire\CredentialCard;
use Closure;
use Filament\Actions\Action;
use Filament\Schemas\Components\Livewire;
use Filament\Support\Icons\Heroicon;

final class CredentialModal
{
    public const string NAME = 'credentialModal';

    public const string SHOW = 'showCredential';

    public static function action(): Action
    {
        return self::modal(Action::make(self::NAME), static fn (array $arguments): array => [
            is_string($arguments['kind'] ?? null) ? $arguments['kind'] : '',
            is_array($arguments['ids'] ?? null) ? array_values(array_filter($arguments['ids'], is_int(...))) : [],
            is_array($arguments['pinIds'] ?? null) ? array_values(array_filter($arguments['pinIds'], is_int(...))) : [],
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @param  list<int>  $pinIds
     * @return array{kind: string, ids: list<int>, pinIds: list<int>}
     */
    public static function arguments(string $kind, array $ids, array $pinIds = []): array
    {
        return ['kind' => $kind, 'ids' => $ids, 'pinIds' => $pinIds];
    }

    /**
     * @param  Closure(mixed): int  $recordId
     * @param  Closure(mixed): bool  $visible
     */
    public static function showAction(string $kind, Closure $recordId, Closure $visible): Action
    {
        return self::modal(Action::make(self::SHOW), static fn (array $arguments, mixed $record): array => [$kind, [$recordId($record)], []])
            ->label('Show credential')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(static fn (mixed $record): bool => $visible($record));
    }

    /**
     * @param  Closure(array<mixed, mixed>, mixed): array{0: string, 1: list<int>, 2: list<int>}  $target
     */
    private static function modal(Action $action, Closure $target): Action
    {
        return $action
            ->modalHeading(static fn (array $arguments, mixed $record): string => match (true) {
                $target($arguments, $record)[2] !== [] => 'Rehearsal credentials',
                $target($arguments, $record)[0] === CredentialKey::PIN => 'Judge PIN card',
                default => 'Password',
            })
            ->modalDescription('Copy it now or reopen it with Show credential until it expires. Only the issuer, or an administrator in the Admin panel, can reopen it.')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions(static fn (array $arguments, mixed $record): array => $target($arguments, $record)[0] === CredentialKey::PIN ? [
                Action::make('printCredential')
                    ->label('Print card')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->alpineClickHandler('window.print()'),
            ] : [])
            ->schema(static function (array $arguments, mixed $record) use ($target): array {
                [$kind, $ids, $pinIds] = $target($arguments, $record);

                return [
                    Livewire::make(CredentialCard::class, ['kind' => $kind, 'ids' => $ids, 'pinIds' => $pinIds])
                        ->key('credential-'.$kind.'-'.implode('-', $ids).'-'.implode('-', $pinIds)),
                ];
            });
    }
}
