<?php
declare(strict_types=1);

namespace SOUI4PHP\Exceptions;

use Exception;

/**
 * 平台不支持异常
 */
class PlatformNotSupportedException extends Exception
{
    public function __construct(string $message = "Platform not supported", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}