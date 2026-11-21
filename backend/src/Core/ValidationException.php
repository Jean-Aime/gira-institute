<?php

declare(strict_types=1);

namespace Gira\Core;

use RuntimeException;

/** Recoverable, user-facing validation failure (rendered as HTTP 422). */
final class ValidationException extends RuntimeException
{
    /** @param array<string,string> $fields */
    public function __construct(string $message, private array $fields = [])
    {
        parent::__construct($message);
    }

    /** @return array<string,string> */
    public function fields(): array
    {
        return $this->fields;
    }
}
