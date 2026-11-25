<?php

declare(strict_types=1);

namespace App\Features\Telegram\Console;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Support\CommandRegistry;
use App\Features\Telegram\Support\TelegramClient;
use Illuminate\Console\Command;

final class RegisterTelegramCommandsCommand extends Command
{
    protected $signature = 'sems:telegram:commands';

    protected $description = 'Publish the bot command menu to Telegram';

    public function handle(TelegramClient $client, CommandRegistry $registry): int
    {
        $commands = array_map(
            static fn (BotCommand $command): array => ['command' => $command->name(), 'description' => mb_substr($command->description(), 0, 256)],
            $registry->all(),
        );

        try {
            $client->call('setMyCommands', ['commands' => $commands]);
        } catch (TelegramApiException $telegramApiException) {
            $this->error($telegramApiException->getMessage());

            return self::FAILURE;
        }

        $this->info('Registered '.count($commands).' commands.');

        return self::SUCCESS;
    }
}
