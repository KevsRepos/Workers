<?php declare(strict_types=1);

namespace App\Modules\Pim\Product;

use App\Modules\Pim\Product\Dto\CreateProductRequestDto;
use App\Modules\Pim\Product\Dto\UpdateProductRequestDto;
use App\Modules\Pim\Product\Dto\ProductResponseDto;
use App\Modules\Pim\Product\Dto\ProductDetailResponseDto;
use App\Modules\Pim\Deposit\Exception\DepositNotFoundException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;
use App\Modules\Pim\Product\Repository;
use App\Modules\Pim\Product\Product;
use App\Lib\Success;

final class Service {
    public function __construct(
        private Repository $repo,
        private Factory $factory,
    ) {}

    /**
     * @throws DepositNotFoundException
     */
    public function save(CreateProductRequestDto $data): Success
    {
        $product = $this->factory->create(
            $data->name,
            $data->salesPrice,
            $data->depositId,
            // $data->bundable,
            $data->sellable,
            $data->rentable,
            $data->quantityInCrate,
            $data->unit
        );

        $this->repo->save($product, true);

        return new Success("ProductCreated", ['id' => $product->id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $query): array
    {
        return $this->repo->search($query);
    }

    /**
     * @throws ProductNotFoundException
     */
    public function getById(string $id): ProductDetailResponseDto
    {
        $product = $this->repo->findById($id);

        if (!$product) {
            throw new ProductNotFoundException();
        }

        return $this->createProductResponse($product);
    }

    public function createProductResponse(Product $product): ProductDetailResponseDto
    {
        return new ProductDetailResponseDto(
            $product->id,
            $product->name,
            $product->salesPrice,
            $product->sellable,
            $product->rentable,
            $product->quantityInCrate,
            $product->deposit ? [
                'id' => $product->deposit->id,
                'singleAmount' => $product->deposit->singleAmount,
                'crateAmount' => $product->deposit->crateAmount,
            ] : null,
            $product->unit,
            $product->createdAt,
            $product->updatedAt
        );
    }

    /**
     * @throws ProductNotFoundException
     * @throws DepositNotFoundException
     */
    public function update(string $id, UpdateProductRequestDto $data): Success
    {
        $product = $this->repo->findById($id);
        if (!$product) {
            throw new ProductNotFoundException();
        }

        $product->name = $data->name;
        $product->salesPrice = $data->salesPrice;
        $product->sellable = $data->sellable;
        $product->rentable = $data->rentable;
        $product->quantityInCrate = $data->quantityInCrate;
        $product->deposit = $this->factory->findDeposit($data->depositId);

        $product->unit = $data->unit;

        $this->repo->save($product, true);

        return new Success("ProductUpdated");
    }

    public function list(int $page = 1, ProductListFilter $filter = ProductListFilter::ALL): ProductResponseDto
    {
        $limit = 20;
        
        $limit = max(1, min(100, $limit));
        $page = max(1, $page);

        $data = $this->repo->listPaginated($page, $limit, $filter);
        $total = $this->repo->countAll($filter);

        $dto = new ProductResponseDto();
        $dto->data = $data;
        $dto->page = $page;
        $dto->limit = $limit;
        $dto->total = $total;

        return $dto;
    }
}
