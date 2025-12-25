<?php
declare(strict_types=1);

namespace SOUI4PHP\Exceptions;

use Exception;

/**
 * 库加载异常
 */
class LibraryLoadException extends Exception
{
    public function __construct(string $message = "Failed to load library", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}