<?php

namespace App\Utils;

use App\Repositories\TransferRepository;
use Exception;

/**
 * Pickup Code Generator
 */
class CodeGenerator
{
    private const CODE_CHARS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const CODE_LENGTH = 6;

    public function __construct(
        private TransferRepository $repository
    ) {}

    /**
     * Generate unique pickup codes
     */
    public function generate(): string
    {
        $chars = str_split(self::CODE_CHARS);

        for ($i = 0; $i < 10; $i++) {
            $code = '';

            for ($j = 0; $j < self::CODE_LENGTH; $j++) {
                $code .= $chars[array_rand($chars)];
            }

            // Check if already exists
            if (!$this->repository->codeExists($code)) {
                return $code;
            }
        }

        throw new Exception('Unable to generate unique pickup code');
    }

    /**
     * Validate pickup code format
     */
    public static function validate(string $code): bool
    {
        return preg_match('/^[A-Z0-9]{' . self::CODE_LENGTH . '}$/', $code) === 1;
    }
}
