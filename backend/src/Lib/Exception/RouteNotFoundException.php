<?php declare(strict_types=1);

namespace App\Lib\Exception;

final class RouteNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
