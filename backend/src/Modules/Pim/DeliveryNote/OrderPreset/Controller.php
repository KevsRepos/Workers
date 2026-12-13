<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\OrderPreset;

use App\Modules\Pim\DeliveryNote\OrderPreset\Dto\CreateOrderPresetRequestDto;
use App\Modules\Pim\DeliveryNote\OrderPreset\Dto\UpdateOrderPresetRequestDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use App\Modules\Pim\DeliveryNote\OrderPreset\Exception\OrderPresetNotFoundException;
use App\Modules\Pim\DeliveryNote\OrderPreset\Exception\OrderPresetProductNotFoundException;

class Controller extends AbstractController
{
    #[Route('/order-presets', methods: ['GET'])]
    public function list(Service $service): JsonResponse
    {
        return $this->json($service->list());
    }

    /**
     * @throws OrderPresetProductNotFoundException
     */
    #[Route('/order-presets', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateOrderPresetRequestDto $dto,
        Service $service,
    ): JsonResponse {
        $result = $service->save($dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    /**
     * @throws OrderPresetNotFoundException
     */
    #[Route('/order-presets/{id}', methods: ['GET'])]
    public function getById(string $id, Service $service): JsonResponse
    {
        return $this->json($service->getById($id));
    }

    /**
     * @throws OrderPresetNotFoundException
     * @throws OrderPresetProductNotFoundException
     */
    #[Route('/order-presets/{id}', methods: ['PUT'])]
    public function update(
        string $id,
        #[MapRequestPayload] UpdateOrderPresetRequestDto $dto,
        Service $service,
    ): JsonResponse {
        $result = $service->update($id, $dto);

        return new JsonResponse($result->getResponse());
    }

    /**
     * @throws OrderPresetNotFoundException
     */
    #[Route('/order-presets/{id}', methods: ['DELETE'])]
    public function delete(string $id, Service $service): JsonResponse
    {
        $result = $service->delete($id);

        return new JsonResponse($result->getResponse());
    }
}
