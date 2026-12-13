<?php declare(strict_types=1);

namespace App\Modules\TimeTracking\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateMonthlyTimeSheetEntryRequestDto
{
    #[Assert\When(
        expression: 'this.type === null',
        constraints: [
            new Assert\NotBlank(message: "TimeSheetEntryDayBlank"),
            new Assert\Range(min: 1, max: 31, notInRangeMessage: "TimeSheetEntryDayInvalid"),
        ],
    )]
    public ?int $day = null;

    #[Assert\When(
        expression: 'this.type === null',
        constraints: [new Assert\NotBlank(message: "TimeSheetEntryStartBlank")],
    )]
    public ?string $start = null;

    #[Assert\When(
        expression: 'this.type === null',
        constraints: [
            new Assert\NotBlank(message: "TimeSheetEntryBreakDurationBlank"),
            new Assert\GreaterThanOrEqual(0, message: "TimeSheetEntryBreakDurationNegative"),
        ],
    )]
    public ?int $breakDuration = null;

    #[Assert\When(
        expression: 'this.type === null',
        constraints: [new Assert\NotBlank(message: "TimeSheetEntryEndBlank")],
    )]
    public ?string $end = null;

    #[Assert\When(
        expression: 'this.start === null && this.breakDuration === null && this.end === null',
        constraints: [new Assert\NotBlank(message: "TimeSheetEntryTypeOrTimesBlank")],
    )]
    #[Assert\When(
        expression: 'this.type !== null',
        constraints: [new Assert\Choice(choices: [2, 3, 4], message: "InvalidTimeSheetEntryType")],
    )]
    public ?int $type = null;
}
