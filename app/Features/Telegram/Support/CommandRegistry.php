<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\Contracts\BotCommand;
use Illuminate\Contracts\Container\Container;

final readonly class CommandRegistry
{
    /**
     * @param  list<class-string<BotCommand>>  $commands
     */
    public function __construct(
        private Container $container,
        private array $commands,
    ) {}

    /**
     * @return list<BotCommand>
     */
    public function all(): array
    {
        $commands = [];

        foreach ($this->commands as $class) {
            $command = $this->container->make($class);

            if ($command instanceof BotCommand) {
                $commands[] = $command;
            }
        }

        return $commands;
    }

    public function find(string $name): ?BotCommand
    {
        foreach ($this->all() as $command) {
            if ($command->name() === $name) {
                return $command;
            }
        }

        return null;
    }
}
