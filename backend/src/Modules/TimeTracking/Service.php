<?php declare(strict_types=1);

namespace App\Modules\TimeTracking;

use App\Lib\JWTExtractor;
use App\Lib\Success;
use App\Modules\TimeTracking\Exception\TimeSheetEntryAlreadyExistsForDayException;
use App\Modules\TimeTracking\Exception\TimeSheetEntryNotFoundException;
use App\Modules\TimeTracking\Exception\InvalidTimeSheetEntryDateException;
use App\Modules\TimeTracking\Exception\InvalidTimeSheetEntryTypeException;
use App\Modules\TimeTracking\Exception\TimeSheetAlreadyExistsException;
use App\Modules\TimeTracking\Exception\TimeSheetNotFoundException;
use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\TimeTracking\Dto\CreateMonthlyTimeSheetRequestDto;
use App\Modules\TimeTracking\Dto\CreateMonthlyTimeSheetEntryRequestDto;
use App\Modules\TimeTracking\Dto\UpdateMonthlyTimeSheetEntryRequestDto;
use App\Modules\TimeTracking\Dto\MonthlyTimeSheetResponseDto;
use App\Modules\TimeTracking\Dto\MonthlyTimeSheetEntryResponseDto;
use App\Modules\Account\Service as AccountService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory,
        private JWTExtractor $jwtExtractor,
        private AccountService $accountService
    ) {}

    /**
     * @throws AccountNotFoundException
     * @throws TimeSheetAlreadyExistsException
     */
    public function createTimeSheet(CreateMonthlyTimeSheetRequestDto $data): Success
    {
        $accountId = $this->jwtExtractor->getUserId();

        $existing = $this->repo->findByAccountMonthYear($accountId, $data->month, $data->year);

        if ($existing) {
            throw new TimeSheetAlreadyExistsException();
        }

        $timeSheet = $this->factory->createTimeSheet($accountId, $data->month, $data->year);

        try {
            $this->repo->save($timeSheet, true);
        } catch (UniqueConstraintViolationException $e) {
            throw new TimeSheetAlreadyExistsException(previous: $e);
        }

        return new Success("TimeSheetCreated", ['id' => $timeSheet->id]);
    }

    public function getCurrentTimeSheet(): ?MonthlyTimeSheetResponseDto
    {
        $accountId = $this->jwtExtractor->getUserId();
        $now = new \DateTimeImmutable();

        $currentTimeSheet = $this->repo->findByAccountMonthYear($accountId, (int)$now->format('n'), (int)$now->format('Y'));

        if (!$currentTimeSheet) {
            return null;
        }

        return $this->normalizeMonthlyTimeSheetEntries($currentTimeSheet);
    }

    public function normalizeMonthlyTimeSheetEntries(MonthlyTimeSheet $timeSheet): MonthlyTimeSheetResponseDto
    {
        $daysInMonth = (int)(new \DateTimeImmutable("{$timeSheet->year}-{$timeSheet->month}-01"))->format('t');

        $entriesByDay = [];
        $totalHours = 0.0;
        foreach ($timeSheet->MonthlyTimeSheetEntries as $entry) {
            if ($entry->type === TimeSheetEntryType::WORK && $entry->start !== null && $entry->end !== null) {
                $workedMinutes = ($entry->end->getTimestamp() - $entry->start->getTimestamp()) / 60 - $entry->breakDuration;
                $entryHours = round($workedMinutes / 60, 2);
                $totalHours += $entryHours;
            } elseif (in_array($entry->type, [TimeSheetEntryType::VACATION, TimeSheetEntryType::SICK_LEAVE, TimeSheetEntryType::HOLIDAY], true)) {
                $entryHours = 8.0;
                $totalHours += $entryHours;
            } else {
                $entryHours = 0.0;
            }

            $entriesByDay[$entry->day] = new MonthlyTimeSheetEntryResponseDto(
                $entry->id,
                $entry->day,
                $entry->start?->format('H:i'),
                $entry->breakDuration,
                $entry->end?->format('H:i'),
                $entryHours,
                strtolower($entry->type->name),
            );
        }

        $now = new \DateTimeImmutable();
        $isCurrentMonth = $timeSheet->month === (int)$now->format('n') && $timeSheet->year === (int)$now->format('Y');
        $maxDay = ($isCurrentMonth ? (int)$now->format('j') : $daysInMonth);

        $entries = [];
        for ($day = 1; $day <= $maxDay; $day++) {
            $entries[] = $entriesByDay[$day] ?? null;
        }

        return new MonthlyTimeSheetResponseDto(
            $timeSheet->id,
            $timeSheet->month,
            $timeSheet->year,
            $entries,
            round($totalHours, 2),
        );
    }

    public function getTimeSheet(string $id): ?MonthlyTimeSheet
    {
        return $this->repo->findById($id);
    }

    /**
     * @return list<int>
     */
    public function getYears(): array
    {
        $accountId = $this->jwtExtractor->getUserId();

        return $this->repo->findYearsByAccount($accountId);
    }

    /**
     * @throws AccountNotFoundException
     */
    public function getByYearMonth(int $year, int $month): ?MonthlyTimeSheetResponseDto
    {
        $accountId = $this->jwtExtractor->getUserId();

        $timeSheet = $this->repo->findByAccountMonthYear($accountId, $month, $year);

        if (!$timeSheet) {
            return null;
        }

        $account = $this->accountService->getAccountByAuthId();
        $dto = $this->normalizeMonthlyTimeSheetEntries($timeSheet);

        return new MonthlyTimeSheetResponseDto(
            $dto->id,
            $dto->month,
            $dto->year,
            $dto->entries,
            $dto->totalHours,
            $account->firstName,
            $account->surname,
            $account->emailAddress,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByYear(int $year): array
    {
        $accountId = $this->jwtExtractor->getUserId();

        return $this->repo->findByAccountAndYear($accountId, $year);
    }

    /**
     * @throws TimeSheetNotFoundException
     * @throws InvalidTimeSheetEntryTypeException
     * @throws InvalidTimeSheetEntryDateException
     * @throws TimeSheetEntryAlreadyExistsForDayException
     */
    public function createEntry(string $timeSheetId, CreateMonthlyTimeSheetEntryRequestDto $data): Success
    {
        $timeSheet = $this->getOwnTimeSheet($timeSheetId);

        if ($data->type !== null) {
            $entry = $this->factory->createEntryForType(
                $timeSheet,
                (int) $data->day,
                $this->parseEntryType($data->type)
            );
        } else {
            $entry = $this->factory->createEntry(
                $timeSheet,
                (int) $data->day,
                $this->parseEntryDate($data->start),
                (int) $data->breakDuration,
                $this->parseEntryDate($data->end)
            );
        }

        try {
            $this->repo->saveEntry($entry, true);
        } catch (UniqueConstraintViolationException $e) {
            throw new TimeSheetEntryAlreadyExistsForDayException(previous: $e);
        }

        return new Success("EntryCreated", ['id' => $entry->id]);
    }

    /**
     * @throws TimeSheetEntryNotFoundException
     * @throws InvalidTimeSheetEntryTypeException
     * @throws InvalidTimeSheetEntryDateException
     * @throws TimeSheetEntryAlreadyExistsForDayException
     */
    public function updateEntry(string $entryId, UpdateMonthlyTimeSheetEntryRequestDto $data): Success
    {
        $entry = $this->getOwnEntry($entryId);

        if ($data->type !== null) {
            $entry->type = $this->parseEntryType($data->type);
            $entry->start = null;
            $entry->breakDuration = null;
            $entry->end = null;
        } else {
            $entry->day = (int) $data->day;
            $entry->start = $this->parseEntryDate($data->start);
            $entry->breakDuration = (int) $data->breakDuration;
            $entry->end = $this->parseEntryDate($data->end);
            $entry->type = TimeSheetEntryType::WORK;
        }

        try {
            $this->repo->saveEntry($entry, true);
        } catch (UniqueConstraintViolationException $e) {
            throw new TimeSheetEntryAlreadyExistsForDayException(previous: $e);
        }

        return new Success("EntryUpdated");
    }

    /**
     * @throws TimeSheetEntryNotFoundException
     */
    public function deleteEntry(string $entryId): Success
    {
        $entry = $this->getOwnEntry($entryId);

        $this->repo->removeEntry($entry, true);

        return new Success("EntryDeleted");
    }

    /**
     * A time sheet of another account is reported as not found, so its existence is not revealed.
     * @throws TimeSheetNotFoundException
     */
    private function getOwnTimeSheet(string $timeSheetId): MonthlyTimeSheet
    {
        $timeSheet = $this->repo->findById($timeSheetId);

        if (!$timeSheet || $timeSheet->account->id !== $this->jwtExtractor->getUserId()) {
            throw new TimeSheetNotFoundException();
        }

        return $timeSheet;
    }

    /**
     * @throws TimeSheetEntryNotFoundException
     */
    private function getOwnEntry(string $entryId): MonthlyTimeSheetEntry
    {
        $entry = $this->repo->findEntryById($entryId);

        if (!$entry || $entry->monthlyTimeSheet->account->id !== $this->jwtExtractor->getUserId()) {
            throw new TimeSheetEntryNotFoundException();
        }

        return $entry;
    }

    /**
     * @throws InvalidTimeSheetEntryTypeException
     */
    private function parseEntryType(int $type): TimeSheetEntryType
    {
        return TimeSheetEntryType::tryFrom($type)
            ?? throw new InvalidTimeSheetEntryTypeException();
    }

    /**
     * @throws InvalidTimeSheetEntryDateException
     */
    private function parseEntryDate(?string $date): \DateTimeImmutable
    {
        // date_create_immutable() returns false on malformed input instead of throwing
        if ($date === null) {
            throw new InvalidTimeSheetEntryDateException();
        }

        return date_create_immutable($date)
            ?: throw new InvalidTimeSheetEntryDateException();
    }
}
