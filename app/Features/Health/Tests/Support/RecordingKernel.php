<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Illuminate\Contracts\Console\Kernel;
use LogicException;
use RuntimeException;
use Symfony\Component\Console\Command\Command;

final class RecordingKernel implements Kernel
{
    /**
     * @var array<int, array{string, array<mixed, mixed>}>
     */
    public array $calls = [];

    public function __construct(
        private readonly int $exitCode = 0,
        private readonly bool $fails = false,
    ) {}

    public function bootstrap(): void {}

    /**
     * @param  mixed  $input
     * @param  mixed  $output
     */
    public function handle($input, $output = null): int
    {
        return 0;
    }

    /**
     * @param  mixed  $command
     * @param  array<mixed, mixed>  $parameters
     * @param  mixed  $outputBuffer
     */
    public function call($command, array $parameters = [], $outputBuffer = null): int
    {
        $this->calls[] = [is_string($command) ? $command : '', $parameters];

        if ($this->fails) {
            throw new RuntimeException('The command crashed.');
        }

        return $this->exitCode;
    }

    /**
     * @param  mixed  $command
     * @param  array<mixed, mixed>  $parameters
     */
    public function queue($command, array $parameters = []): never
    {
        throw new LogicException('The recording kernel does not queue commands.');
    }

    /**
     * @return array<string, Command>
     */
    public function all(): array
    {
        return [];
    }

    public function output(): string
    {
        return '';
    }

    /**
     * @param  mixed  $input
     * @param  mixed  $status
     */
    public function terminate($input, $status): void {}
}
