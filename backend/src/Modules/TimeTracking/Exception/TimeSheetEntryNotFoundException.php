<?php declare(strict_types=1);

namespace App\Modules\TimeTracking\Exception;

use App\Lib\Exception\BusinessException;

final class TimeSheetEntryNotFoundException extends BusinessException
{
    public function getHttpStatus(): int
    {
        return 404;
    }
}
