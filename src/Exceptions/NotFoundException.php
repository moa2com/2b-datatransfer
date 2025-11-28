<?php

namespace App\Exceptions;

/**
 * Resource Not Found Exception
 */
class NotFoundException extends AppException
{
    public function __construct(string $message = "Resource not found")
    {
        parent::__construct($message, 0, 404);
    }
}
