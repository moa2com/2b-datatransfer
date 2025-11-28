<?php

namespace App\Exceptions;

/**
 * Application Exception Base Class
 */
class AppException extends \Exception
{
    protected int $statusCode = 500;
    protected array $data = [];

    public function __construct(string $message = "", int $code = 0, int $statusCode = 500, array $data = [])
    {
        parent::__construct($message, $code);
        $this->statusCode = $statusCode;
        $this->data = $data;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getData(): array
    {
        return $this->data;
    }
}
