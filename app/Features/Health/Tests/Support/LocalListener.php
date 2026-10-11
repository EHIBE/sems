<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use RuntimeException;

final class LocalListener
{
    /**
     * @var resource|null
     */
    private $socket;

    private function __construct(private readonly int $port) {}

    public static function open(): self
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new RuntimeException('The test could not open a local socket.');
        }

        $name = (string) stream_socket_get_name($socket, false);
        $listener = new self((int) substr($name, (int) strrpos($name, ':') + 1));
        $listener->socket = $socket;

        return $listener;
    }

    public function port(): int
    {
        return $this->port;
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }

        $this->socket = null;
    }
}
