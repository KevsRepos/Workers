<?php declare(strict_types=1);

namespace App\Lib\Exception;

final class ForbiddenException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 403;
    }
}
