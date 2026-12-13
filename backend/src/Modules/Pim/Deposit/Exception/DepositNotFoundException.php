<?php declare(strict_types=1);

namespace App\Modules\Pim\Deposit\Exception;

use App\Lib\Exception\BusinessException;

final class DepositNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
