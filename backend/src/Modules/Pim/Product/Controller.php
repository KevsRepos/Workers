<?php

namespace App\Modules\Pim\Product;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Modules\Pim\Product\Service;
use App\Modules\Pim\Product\Dto\CreateProductRequestDto;
use App\Modules\Pim\Product\Dto\UpdateProductRequestDto;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Modules\Pim\Deposit\Exception\DepositNotFoundException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;

class Controller extends AbstractController
{
    #[Route('/products/list/{filter}/{page}', methods: ['GET'])]
    public function listProducts(string $filter, int $page, Service $service): JsonResponse
    {
        $page = max(1, $page);
        $filterEnum = ProductListFilter::tryFrom($filter) ?? ProductListFilter::ALL;

        $result = $service->list($page, $filterEnum);

        return $this->json($result);
    }

    #[Route('/products/search', methods: ['GET'])]
    public function searchProducts(Request $request, Service $service): JsonResponse {
        $query = $request->query->get('productName', '');
        $results = $service->search($query);

        return $this->json($results);
    }

    /**
     * @throws ProductNotFoundException
     */
    #[Route('/products/{id}', methods: ['GET'])]
    public function getProductById(string $id, Service $service): JsonResponse
    {
        $response = $service->getById($id);

        return new JsonResponse($response);
    }

    /**
     * @throws DepositNotFoundException
     */
    #[Route('/products', methods: ['POST'])]
    public function createProduct(
        #[MapRequestPayload] CreateProductRequestDto $dto,
        Service $service
    ): JsonResponse
    {
        $result = $service->save($dto);

        return new JsonResponse($result->getResponse(), 201);
    }

    /**
     * @throws DepositNotFoundException
     * @throws ProductNotFoundException
     */
    #[Route('/products/{id}', methods: ['PUT'])]
    public function updateProduct(
        string $id,
        #[MapRequestPayload] UpdateProductRequestDto $dto,
        Service $service
    ): JsonResponse
    {
        $result = $service->update($id, $dto);

        return new JsonResponse($result->getMessage(), 200);
    }
}
