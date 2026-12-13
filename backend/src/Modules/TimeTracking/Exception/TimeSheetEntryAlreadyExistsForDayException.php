<?php declare(strict_types=1);

namespace App\Modules\TimeTracking\Exception;

use App\Lib\Exception\BusinessException;

final class TimeSheetEntryAlreadyExistsForDayException extends BusinessException
{
}
