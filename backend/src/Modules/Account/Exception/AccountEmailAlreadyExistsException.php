<?php declare(strict_types=1);

namespace App\Modules\Account\Exception;

use App\Lib\Exception\BusinessException;

final class AccountEmailAlreadyExistsException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 409;
    }
}
