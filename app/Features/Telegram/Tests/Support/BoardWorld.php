<?php

declare(strict_types=1);

namespace App\Features\Telegram\Tests\Support;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Enums\ChatKind;
use App\Features\Telegram\Support\CommandRegistry;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use RuntimeException;

final class BoardWorld
{
    public const int VERSION = 17;

    public static function edition(bool $rehearsal = false): int
    {
        $factory = EditionFactory::new()->active();

        return ($rehearsal ? $factory->rehearsal() : $factory->real())->createOne()->id;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function publish(int $editionId, array $overrides = [], int $version = self::VERSION): void
    {
        PublishedSnapshotFactory::new()
            ->forEdition($editionId)
            ->versioned($version)
            ->withPayload([...self::payload($version), ...$overrides])
            ->createOne();
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(int $version = self::VERSION): array
    {
        return [
            'schema_version' => 2,
            'edition' => ['name' => 'NDDU Intramurals 2026', 'year' => 2026],
            'generated_at' => '2026-12-14T16:05:00+08:00',
            'version' => $version,
            'final' => false,
            'standings' => self::standings(),
            'recent' => self::recent(),
            'notes' => [],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function standings(): array
    {
        return [
            self::standing(1, 'BC', 'Business College', 27.0, [2, 1, 0], false),
            self::standing(2, 'CEAT', 'Engineering <& Tech>', 26.3, [1, 2, 1], false),
            self::standing(3, 'SHS', 'Senior High', 10.0, [0, 0, 2], true),
            self::standing(3, 'CHS', 'Health Sciences', 10.0, [0, 0, 0], true),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recent(): array
    {
        return [
            self::result('Basketball', 'Sports', ['BC', 'CEAT', 'SHS'], '2026-12-14T16:05:00+08:00', false),
            self::result('Chess', 'Academics', ['CEAT', 'BC', 'CHS'], '2026-12-14T11:00:00+08:00', true),
            self::result('Basketball (Women)', 'Sports', ['SHS', 'CHS'], '2026-12-13T15:00:00+08:00', false),
        ];
    }

    public static function ask(string $command, string $argument = '', int $chatId = 555, ChatKind $kind = ChatKind::Private): TelegramReply
    {
        $handler = resolve(CommandRegistry::class)->find($command);

        if (! $handler instanceof BotCommand) {
            throw new RuntimeException('No command '.$command);
        }

        return $handler->handle(new BotRequest($chatId, $kind, $command, $argument));
    }

    /**
     * @param  array{int, int, int}  $medals
     * @return array<string, mixed>
     */
    private static function standing(int $rank, string $code, string $name, float $points, array $medals, bool $tied): array
    {
        return [
            'rank' => $rank,
            'team' => ['code' => $code, 'name' => $name, 'squad_name' => $name, 'colors' => ['fill' => '#000000', 'text' => '#000000', 'outline' => null], 'logo' => null],
            'points' => $points,
            'gold' => $medals[0],
            'silver' => $medals[1],
            'bronze' => $medals[2],
            'events_counted' => 3,
            'tied' => $tied,
        ];
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, mixed>
     */
    private static function result(string $event, string $category, array $codes, string $releasedAt, bool $corrected): array
    {
        return [
            'event' => $event,
            'category' => $category,
            'ranks' => array_map(static fn (string $code, int $index): array => ['rank' => $index + 1, 'code' => $code], $codes, array_keys($codes)),
            'released_at' => $releasedAt,
            'corrected' => $corrected,
            'previous_ranks' => [],
        ];
    }
}
