<?php declare(strict_types=1);

namespace App\Modules\Pim\Product\Exception;

use App\Lib\Exception\BusinessException;

final class ProductNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
