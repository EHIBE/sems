<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use Closure;
use ErrorException;

final readonly class SnapshotFile
{
    public function __construct(
        private PublicSnapshotSettings $settings,
        private SnapshotJson $json,
        private ?Closure $mover = null,
        private ?Closure $remover = null,
    ) {}

    public function write(int $version, string $json): void
    {
        $document = $this->json->decode($json);

        if ($document === null || ($document['version'] ?? null) !== $version) {
            throw SnapshotWriteException::versionMismatch($version);
        }

        $path = $this->settings->path;
        $directory = dirname($path);
        $temporary = $directory.DIRECTORY_SEPARATOR.'.'.basename($path).'.'.bin2hex(random_bytes(6)).'.tmp';

        $this->ensureDirectory($directory);

        try {
            $this->writeTemporary($temporary, $json, $directory);
            $this->replace($temporary, $path);
        } catch (SnapshotWriteException $exception) {
            $this->discard($temporary);

            throw $exception;
        } catch (ErrorException $exception) {
            $this->discard($temporary);

            throw SnapshotWriteException::replace($path, $exception);
        }
    }

    public function exists(): bool
    {
        return is_file($this->settings->path);
    }

    public function remove(): void
    {
        $path = $this->settings->path;

        if (! is_file($path)) {
            return;
        }

        $remover = $this->remover ?? unlink(...);

        try {
            $removed = $remover($path);
        } catch (ErrorException $errorException) {
            throw SnapshotWriteException::remove($path, $errorException);
        }

        if ($removed !== true) {
            throw SnapshotWriteException::remove($path);
        }
    }

    public function currentVersion(): ?int
    {
        $version = $this->document()['version'] ?? null;

        return is_int($version) ? $version : null;
    }

    public function currentEditionId(): ?int
    {
        return $this->json->editionId($this->document());
    }

    public function matches(int $editionId, int $version, string $generatedAt): bool
    {
        $document = $this->document();

        return $this->json->editionId($document) === $editionId
            && ($document['version'] ?? null) === $version
            && ($document['generated_at'] ?? null) === $generatedAt;
    }

    public function contents(): ?string
    {
        $path = $this->settings->path;

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        try {
            $contents = file_get_contents($path);
        } catch (ErrorException) {
            return null;
        }

        return $contents === false ? null : $contents;
    }

    /**
     * @return array<string, mixed>
     */
    private function document(): array
    {
        $contents = $this->contents();

        return $contents === null ? [] : ($this->json->decode($contents) ?? []);
    }

    private function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        try {
            $created = mkdir($directory, 0755, true);
        } catch (ErrorException $errorException) {
            throw SnapshotWriteException::directory($directory, $errorException);
        }

        if (! $created && ! is_dir($directory)) {
            throw SnapshotWriteException::directory($directory);
        }
    }

    private function writeTemporary(string $temporary, string $json, string $directory): void
    {
        $handle = fopen($temporary, 'xb');

        if ($handle === false) {
            throw SnapshotWriteException::temporaryFile($directory);
        }

        $written = fwrite($handle, $json);
        $flushed = fflush($handle) && fsync($handle);
        fclose($handle);

        if ($written !== strlen($json) || ! $flushed) {
            throw SnapshotWriteException::temporaryFile($directory);
        }

        chmod($temporary, 0644);
    }

    private function replace(string $temporary, string $path): void
    {
        $mover = $this->mover ?? rename(...);

        if ($mover($temporary, $path) !== true) {
            throw SnapshotWriteException::replace($path);
        }
    }

    private function discard(string $temporary): void
    {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
}
