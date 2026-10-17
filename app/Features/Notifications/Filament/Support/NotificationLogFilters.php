<?php

declare(strict_types=1);

namespace App\Features\Notifications\Filament\Support;

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Models\NotificationLogEntry;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

final class NotificationLogFilters
{
    /**
     * @param  array<int, string>  $editionNames
     * @return array<int, BaseFilter>
     */
    public static function all(array $editionNames): array
    {
        return [
            SelectFilter::make('edition_id')
                ->label('Edition')
                ->options($editionNames),
            Filter::make('created_at')
                ->label('Date range')
                ->schema([
                    DatePicker::make('from')->label('From'),
                    DatePicker::make('until')->label('Until'),
                ])
                ->columns(2)
                ->query(self::applyDateRange(...))
                ->indicateUsing(self::indicators(...)),
            SelectFilter::make('status')
                ->label('Status')
                ->options(self::statuses()),
            SelectFilter::make('channel')
                ->label('Channel')
                ->options(self::channels()),
            SelectFilter::make('notification_type')
                ->label('Type')
                ->options(self::types())
                ->searchable(),
        ];
    }

    /**
     * @param  Builder<NotificationLogEntry>  $query
     * @param  array<string, mixed>  $data
     */
    private static function applyDateRange(Builder $query, array $data): void
    {
        $displayTimezone = config()->string('sems.display_timezone');
        $storageTimezone = config()->string('app.timezone');
        $from = self::localDay($data['from'] ?? null, $displayTimezone);
        $until = self::localDay($data['until'] ?? null, $displayTimezone);

        if ($from instanceof CarbonImmutable) {
            $query->where('created_at', '>=', $from->startOfDay()->setTimezone($storageTimezone));
        }

        if ($until instanceof CarbonImmutable) {
            $query->where('created_at', '<=', $until->endOfDay()->setTimezone($storageTimezone));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function indicators(array $data): array
    {
        $displayTimezone = config()->string('sems.display_timezone');
        $indicators = [];

        foreach (['from' => 'From', 'until' => 'Until'] as $field => $label) {
            $day = self::localDay($data[$field] ?? null, $displayTimezone);

            if ($day instanceof CarbonImmutable) {
                $indicators[$field] = $label.' '.$day->toDateString();
            }
        }

        return $indicators;
    }

    /**
     * @return array<string, string>
     */
    private static function statuses(): array
    {
        $options = [];

        foreach (DeliveryStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function channels(): array
    {
        $options = [];

        foreach (NotificationChannel::cases() as $channel) {
            $options[$channel->value] = $channel->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function types(): array
    {
        $options = [];

        foreach (NotificationType::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }

    private static function localDay(mixed $value, string $timezone): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return null;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($value, $timezone);
    }
}
