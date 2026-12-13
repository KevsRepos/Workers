<?php

namespace App\Modules\Pim\DeliveryNote;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Modules\Pim\DeliveryNote\Service;
use App\Modules\Pim\DeliveryNote\Dto\CreateDeliveryNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\CreateReturnNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\UpdateDeliveryNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteProductsQuantitiesDto;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Modules\Customer\Address\Exception\CustomerAddressDoesNotBelongToCustomerException;
use App\Modules\Customer\Address\Exception\CustomerAddressNotFoundException;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteIdMismatchException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteNotFoundException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteProductDoesNotBelongToDeliveryNoteException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteProductNotFoundException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteDateException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteProductIdsException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteStatusException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;

class Controller extends AbstractController
{
    /**
     * @throws InvalidDeliveryNoteStatusException
     */
    #[Route('/delivery-notes/{status}', methods: ['GET'])]
    public function listDeliveryNotes(string $status, Service $service): JsonResponse
    {
        $deliveryNotes = $service->listByStatus((int)$status);
        return $this->json($deliveryNotes);
    }

    /**
     * @throws DeliveryNoteNotFoundException
     */
    #[Route('/delivery-note/{id}', methods: ['GET'])]
    public function getDeliveryNoteById(string $id, Service $service): JsonResponse
    {
        return $this->json($service->getById($id));
    }

    /*
     * Example JSON:
     * {
     *     "customerId": "...",
     *     "deliveryDate": "2026-03-10",
     *     "delivery": true,
     *     "deliveryNoteProducts": [
     *         { "productId": "0x01997d1bd1427b94aacc3bc36204e04c", "quantity": 1 },
     *         { "productId": "0x01997d1bd14470f1a9594c0b9a9fb1fa", "quantity": 2 },
     *         { "productId": "0x01997d1bd1457858b5eb9a2784cfa04b", "quantity": 3 }
     *     ]
     * }
     */
    /**
     * @throws CustomerAddressDoesNotBelongToCustomerException
     * @throws CustomerAddressNotFoundException
     * @throws CustomerNotFoundException
     * @throws InvalidDeliveryNoteDateException
     * @throws ProductNotFoundException
     */
    #[Route('/delivery-notes', methods: ['POST'])]
    public function createDeliveryNote(
        #[MapRequestPayload] CreateDeliveryNoteRequestDto $dto,
        Service $service
    ): JsonResponse
    {
        $result = $service->save($dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    /**
     * @throws CustomerAddressDoesNotBelongToCustomerException
     * @throws CustomerAddressNotFoundException
     * @throws CustomerNotFoundException
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteDateException
     * @throws InvalidDeliveryNoteProductIdsException
     * @throws ProductNotFoundException
     */
    #[Route('/delivery-notes/{id}', methods: ['PUT'])]
    public function updateDeliveryNote(#[MapRequestPayload] UpdateDeliveryNoteRequestDto $dto, string $id, Service $service): JsonResponse
    {
        $result = $service->update($id, $dto);

        return new JsonResponse($result->getResponse());
    }

    /**
     * @throws DeliveryNoteNotFoundException
     * @throws DeliveryNoteProductNotFoundException
     * @throws InvalidDeliveryNoteProductIdsException
     */
    #[Route('/delivery-notes/{id}/products/quantities', methods: ['PUT'])]
    public function updateDeliveryNoteProducts(#[MapRequestPayload] DeliveryNoteProductsQuantitiesDto $dto, string $id, Service $service): JsonResponse
    {
        $result = $service->updateProductQuantities($id, $dto);

        return new JsonResponse($result->getResponse());
    }

    /**
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteStatusException
     */
    #[Route('/delivery-note/{id}/status/{status}', methods: ['PUT'])]
    public function updateStatus(string $id, int $status, Service $service): JsonResponse
    {
        $result = $service->updateStatus($id, $status);

        return new JsonResponse($result->getMessage(), 200);
    }

    #[Route('/delivery-notes/{id}', methods: ['DELETE'])]
    public function deleteDeliveryNote(string $id): JsonResponse
    {
        // TODO: Delete delivery note by $id
        return $this->json(['status' => 'deleted', 'id' => $id]);
    }

    /**
     * @throws DeliveryNoteIdMismatchException
     * @throws DeliveryNoteNotFoundException
     * @throws DeliveryNoteProductDoesNotBelongToDeliveryNoteException
     * @throws InvalidDeliveryNoteProductIdsException
     */
    #[Route('/delivery-notes/{id}/return-note', methods: ['POST'])]
    public function createReturnNote(string $id, #[MapRequestPayload] CreateReturnNoteRequestDto $dto, Service $service): JsonResponse
    {
        $result = $service->createReturnNote($id, $dto);

        return new JsonResponse($result->getResponse());
    }

    /**
     * @throws DeliveryNoteNotFoundException
     */
    #[Route('/delivery-notes/{id}/return-unions', methods: ['GET'])]
    public function getReturnUnions(string $id, Service $service): JsonResponse
    {
        return $this->json($service->getReturnUnions($id));
    }
}
