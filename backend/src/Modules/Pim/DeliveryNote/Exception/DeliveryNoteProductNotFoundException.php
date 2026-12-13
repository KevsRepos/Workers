<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\Exception;

use App\Lib\Exception\BusinessException;

final class DeliveryNoteProductNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
