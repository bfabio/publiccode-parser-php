<?php

declare(strict_types=1);

namespace Bfabio\PublicCodeParser;

class ValidationError
{
    public const CAUSE_TIMEOUT = 'timeout';
    public const CAUSE_RATE_LIMITED = 'rate_limited';

    private int $line;
    private int $column;
    private string $key;
    private string $description;
    private string $file;
    private ?string $cause;

    public function __construct(
        int $line,
        int $column,
        string $key,
        string $description,
        string $file = 'publiccode.yml',
        ?string $cause = null,
    ) {
        $this->line = $line;
        $this->column = $column;
        $this->key = $key;
        $this->description = $description;
        $this->file = $file;
        $this->cause = $cause;
    }

    public function getType(): string
    {
        return 'error';
    }

    /**
     * Name of the file the message is about: the path given to parseFile(),
     * or publiccode.yml for content passed to parse().
     */
    public function getFile(): string
    {
        return $this->file;
    }

    /**
     * Why the network check behind the error failed when the reason says
     * nothing about the file: CAUSE_TIMEOUT, CAUSE_RATE_LIMITED or null.
     */
    public function getCause(): ?string
    {
        return $this->cause;
    }

    /**
     * Whether the error comes from a network check that timed out or was
     * rate limited, so the same file may pass when parsed again later.
     */
    public function isTemporary(): bool
    {
        return $this->cause !== null;
    }

    public function getLine(): int
    {
        return $this->line;
    }

    public function getColumn(): int
    {
        return $this->column;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function __toString(): string
    {
        $key = $this->key !== '' ? $this->key . ': ' : '';

        return sprintf(
            '%s:%d:%d: error: %s%s',
            $this->file,
            $this->line,
            $this->column,
            $key,
            $this->description,
        );
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $file = (string) ($data['file'] ?? '');
        $cause = isset($data['cause']) ? (string) $data['cause'] : null;

        return new self(
            (int) ($data['line'] ?? 0),
            (int) ($data['column'] ?? 0),
            (string) ($data['key'] ?? ''),
            (string) ($data['description'] ?? ''),
            $file !== '' ? $file : 'publiccode.yml',
            $cause,
        );
    }

    public static function fromString(string $message): self
    {
        $matches = [];
        if (preg_match(
            '/^(.+?):(\d+):(\d+): error: (?:(.*?): )?(.*)$/s',
            $message,
            $matches,
        ) === 1) {
            return new self(
                (int) $matches[2],
                (int) $matches[3],
                $matches[4],
                $matches[5],
                $matches[1],
            );
        }

        return new self(0, 0, '', $message);
    }
}
