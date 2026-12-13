<?php declare(strict_types=1);

namespace App\Modules\Pim\ProductUnion\Exception;

use App\Lib\Exception\BusinessException;

final class ProductUnionNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
