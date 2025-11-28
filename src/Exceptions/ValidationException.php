<?php

namespace App\Exceptions;

/**
 * Validation Exception
 */
class ValidationException extends AppException
{
    public function __construct(string $message = "Validation failed", array $data = [])
    {
        parent::__construct($message, 0, 400, $data);
    }
}
