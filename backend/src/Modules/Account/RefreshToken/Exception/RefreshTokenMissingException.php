<?php declare(strict_types=1);

namespace App\Modules\Account\RefreshToken\Exception;

use App\Lib\Exception\BusinessException;

final class RefreshTokenMissingException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 401;
    }
}
