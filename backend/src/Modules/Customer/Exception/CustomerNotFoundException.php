<?php declare(strict_types=1);

namespace App\Modules\Customer\Exception;

use App\Lib\Exception\BusinessException;

final class CustomerNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
