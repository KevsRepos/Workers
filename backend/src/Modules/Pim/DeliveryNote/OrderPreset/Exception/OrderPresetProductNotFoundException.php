<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\OrderPreset\Exception;

use App\Lib\Exception\BusinessException;

final class OrderPresetProductNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
