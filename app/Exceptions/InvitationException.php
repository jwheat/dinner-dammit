<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when an invitation cannot be created or accepted.
 */
class InvitationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }
}
