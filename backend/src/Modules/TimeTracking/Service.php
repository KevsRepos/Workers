<?php declare(strict_types=1);

namespace App\Modules\TimeTracking;

use Error;
use Exception;
use App\Lib\JWTExtractor;
use App\Lib\Success;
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

    public function createTimeSheet(CreateMonthlyTimeSheetRequestDto $data): Error|Success
    {
        $accountId = $this->jwtExtractor->getUserId();

        if (!$accountId) {
            return new Error("Unauthorized", 401);
        }

        $existing = $this->repo->findByAccountMonthYear($accountId, $data->month, $data->year);

        if ($existing) {
            return new Error("TimeSheetAlreadyExists", 400);
        }

        $timeSheet = $this->factory->createTimeSheet($accountId, $data->month, $data->year);

        try {
            $this->repo->save($timeSheet, true);
        } catch (UniqueConstraintViolationException) {
            return new Error("TimeSheetAlreadyExists", 400);
        } catch (Exception $e) {
            return new Error($e->getMessage(), 500);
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

    public function createEntry(string $timeSheetId, CreateMonthlyTimeSheetEntryRequestDto $data): Error|Success
    {
        $timeSheet = $this->repo->findById($timeSheetId);
        if (!$timeSheet) {
            return new Error("TimeSheetNotFound", 404);
        }

        if ($data->type !== null) {
            $entry = $this->factory->createEntryForType(
                $timeSheet,
                (int) $data->day,
                TimeSheetEntryType::from($data->type)
            );
        } else {
            $entry = $this->factory->createEntry(
                $timeSheet,
                (int) $data->day,
                new \DateTimeImmutable($data->start),
                (int) $data->breakDuration,
                new \DateTimeImmutable($data->end)
            );
        }

        try {
            $this->repo->saveEntry($entry, true);
        } catch (UniqueConstraintViolationException) {
            return new Error("EntryAlreadyExistsForDay", 400);
        } catch (Exception $e) {
            return new Error($e->getMessage(), 500);
        }

        return new Success("EntryCreated", ['id' => $entry->id]);
    }

    public function updateEntry(string $entryId, UpdateMonthlyTimeSheetEntryRequestDto $data): Error|Success
    {
        $entry = $this->repo->findEntryById($entryId);
        if (!$entry) {
            return new Error("EntryNotFound", 404);
        }

        if ($data->type !== null) {
            $entry->type = TimeSheetEntryType::from($data->type);
            $entry->start = null;
            $entry->breakDuration = null;
            $entry->end = null;
        } else {
            $entry->day = (int) $data->day;
            $entry->start = new \DateTimeImmutable($data->start);
            $entry->breakDuration = (int) $data->breakDuration;
            $entry->end = new \DateTimeImmutable($data->end);
            $entry->type = TimeSheetEntryType::WORK;
        }

        try {
            $this->repo->saveEntry($entry, true);
        } catch (UniqueConstraintViolationException) {
            return new Error("EntryAlreadyExistsForDay", 400);
        } catch (Exception $e) {
            return new Error($e->getMessage(), 500);
        }

        return new Success("EntryUpdated");
    }

    public function deleteEntry(string $entryId): Error|Success
    {
        $entry = $this->repo->findEntryById($entryId);
        if (!$entry) {
            return new Error("EntryNotFound", 404);
        }

        try {
            $this->repo->removeEntry($entry, true);
        } catch (Exception $e) {
            return new Error($e->getMessage(), 500);
        }

        return new Success("EntryDeleted");
    }
}
