<?php declare(strict_types=1);

namespace App\Modules\TimeTracking;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Modules\TimeTracking\Dto\CreateMonthlyTimeSheetRequestDto;
use App\Modules\TimeTracking\Dto\CreateMonthlyTimeSheetEntryRequestDto;
use App\Modules\TimeTracking\Dto\UpdateMonthlyTimeSheetEntryRequestDto;
use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\TimeTracking\Exception\InvalidTimeSheetEntryDateException;
use App\Modules\TimeTracking\Exception\InvalidTimeSheetEntryTypeException;
use App\Modules\TimeTracking\Exception\TimeSheetAlreadyExistsException;
use App\Modules\TimeTracking\Exception\TimeSheetEntryAlreadyExistsForDayException;
use App\Modules\TimeTracking\Exception\TimeSheetEntryNotFoundException;
use App\Modules\TimeTracking\Exception\TimeSheetNotFoundException;

class Controller extends AbstractController
{
    /**
     * @throws AccountNotFoundException
     * @throws TimeSheetAlreadyExistsException
     */
    #[Route('/time-sheets/current/create', methods: ['POST'])]
    public function createTimeSheet(
        #[MapRequestPayload] CreateMonthlyTimeSheetRequestDto $dto,
        Service $service
    ): JsonResponse {
        $result = $service->createTimeSheet($dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    #[Route('/time-sheets/years', methods: ['GET'])]
    public function getYears(Service $service): JsonResponse
    {
        return $this->json($service->getYears());
    }

    #[Route('/time-sheets/current', methods: ['GET'])]
    public function getCurrentTimeSheet(Service $service): JsonResponse
    {
        $timeSheet = $service->getCurrentTimeSheet();

        return $this->json($timeSheet ?: []);
    }

    #[Route('/time-sheets/{year}', methods: ['GET'], requirements: ['year' => '\d+'])]
    public function listByYear(int $year, Service $service): JsonResponse
    {
        return $this->json($service->listByYear($year));
    }

    /**
     * @throws AccountNotFoundException
     */
    #[Route('/time-sheets/{year}/{month}', methods: ['GET'], requirements: ['year' => '\d+', 'month' => '\d+'])]
    public function getByYearMonth(int $year, int $month, Service $service): JsonResponse
    {
        return $this->json($service->getByYearMonth($year, $month));
    }

    // #[Route('/time-sheets/detail/{id}', methods: ['GET'])]
    // public function getTimeSheet(string $id, Service $service): JsonResponse
    // {
    //     $timeSheet = $service->getTimeSheet($id);
    //     if (!$timeSheet) {
    //         return new JsonResponse(['error' => 'TimeSheetNotFound'], 404);
    //     }

    //     return $this->json($service->normalizeMonthlyTimeSheetEntries($timeSheet));
    // }

    /**
     * @throws InvalidTimeSheetEntryDateException
     * @throws InvalidTimeSheetEntryTypeException
     * @throws TimeSheetEntryAlreadyExistsForDayException
     * @throws TimeSheetNotFoundException
     */
    #[Route('/time-sheets/{id}/entries', methods: ['POST'])]
    public function createEntry(
        string $id,
        #[MapRequestPayload] CreateMonthlyTimeSheetEntryRequestDto $dto,
        Service $service
    ): JsonResponse {
        $result = $service->createEntry($id, $dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    /**
     * @throws InvalidTimeSheetEntryDateException
     * @throws InvalidTimeSheetEntryTypeException
     * @throws TimeSheetEntryAlreadyExistsForDayException
     * @throws TimeSheetEntryNotFoundException
     */
    #[Route('/time-sheets/entries/{id}', methods: ['PUT'])]
    public function updateEntry(
        string $id,
        #[MapRequestPayload] UpdateMonthlyTimeSheetEntryRequestDto $dto,
        Service $service
    ): JsonResponse {
        $result = $service->updateEntry($id, $dto);

        return new JsonResponse($result->getMessage(), 200);
    }

    /**
     * @throws TimeSheetEntryNotFoundException
     */
    #[Route('/time-sheets/entries/{id}', methods: ['DELETE'])]
    public function deleteEntry(string $id, Service $service): JsonResponse
    {
        $result = $service->deleteEntry($id);

        return new JsonResponse($result->getMessage(), 200);
    }
}
