<?php declare(strict_types=1);

namespace App\Lib\Exception;

/**
 * No authenticated user could be determined from the current request.
 */
final class UnauthenticatedException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 401;
    }
}
