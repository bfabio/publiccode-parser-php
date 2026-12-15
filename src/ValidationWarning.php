<?php

declare(strict_types=1);

namespace Bfabio\PublicCodeParser;

class ValidationWarning
{
    private int $line;
    private int $column;
    private string $key;
    private string $description;
    private string $file;

    public function __construct(
        int $line,
        int $column,
        string $key,
        string $description,
        string $file = 'publiccode.yml',
    ) {
        $this->line = $line;
        $this->column = $column;
        $this->key = $key;
        $this->description = $description;
        $this->file = $file;
    }

    public function getType(): string
    {
        return 'warning';
    }

    /**
     * Name of the file the message is about: the path given to parseFile(),
     * or publiccode.yml for content passed to parse().
     */
    public function getFile(): string
    {
        return $this->file;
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
            '%s:%d:%d: warning: %s%s',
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

        return new self(
            (int) ($data['line'] ?? 0),
            (int) ($data['column'] ?? 0),
            (string) ($data['key'] ?? ''),
            (string) ($data['description'] ?? ''),
            $file !== '' ? $file : 'publiccode.yml',
        );
    }

    public static function fromString(string $message): self
    {
        $matches = [];
        if (preg_match(
            '/^(.+?):(\d+):(\d+): warning: (?:(.*?): )?(.*)$/s',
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
