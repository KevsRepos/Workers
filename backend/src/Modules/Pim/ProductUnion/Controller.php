<?php

namespace App\Modules\Pim\ProductUnion;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Modules\Pim\ProductUnion\Dto\CreateProductUnionRequestDto;
use App\Modules\Pim\ProductUnion\Dto\UpdateProductUnionRequestDto;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Modules\Pim\ProductUnion\Exception\ProductUnionContainsDuplicateProductException;
use App\Modules\Pim\ProductUnion\Exception\ProductUnionNotFoundException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;

class Controller extends AbstractController
{
    #[Route('/product-unions', methods: ['GET'])]
    public function list(Service $service): JsonResponse
    {
        return $this->json($service->list());
    }

    /**
     * @throws ProductNotFoundException
     * @throws ProductUnionContainsDuplicateProductException
     */
    #[Route('/product-unions', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateProductUnionRequestDto $dto,
        Service $service
    ): JsonResponse
    {
        $result = $service->save($dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    /**
     * @throws ProductUnionNotFoundException
     */
    #[Route('/product-unions/{id}', methods: ['GET'])]
    public function getById(string $id, Service $service): JsonResponse
    {
        $result = $service->getById($id);

        return $this->json($result);
    }

    /**
     * @throws ProductNotFoundException
     * @throws ProductUnionContainsDuplicateProductException
     * @throws ProductUnionNotFoundException
     */
    #[Route('/product-unions/{id}', methods: ['PUT'])]
    public function update(
        string $id,
        #[MapRequestPayload] UpdateProductUnionRequestDto $dto,
        Service $service
    ): JsonResponse
    {
        $result = $service->update($id, $dto);

        return new JsonResponse($result->getMessage(), 200);
    }
}
