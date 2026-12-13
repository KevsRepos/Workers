<?php declare(strict_types=1);

namespace App\Modules\Pim\ProductUnion;

use App\Modules\Pim\Product\Exception\ProductNotFoundException;
use App\Modules\Pim\ProductUnion\Dto\CreateProductUnionRequestDto;
use App\Modules\Pim\ProductUnion\Dto\UpdateProductUnionRequestDto;
use App\Modules\Pim\ProductUnion\Exception\ProductUnionContainsDuplicateProductException;
use App\Modules\Pim\ProductUnion\Exception\ProductUnionNotFoundException;
use App\Lib\Success;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory
    ) {}

    /**
     * @throws ProductNotFoundException
     * @throws ProductUnionContainsDuplicateProductException
     */
    public function save(CreateProductUnionRequestDto $data): Success
    {
        $productUnion = $this->factory->create($data->name);

        try {
            $this->repo->save($productUnion, true);

            $products = $this->factory->createProducts($productUnion, $data->productIds);
            $this->repo->saveProducts($products);
        } catch (UniqueConstraintViolationException $e) {
            throw new ProductUnionContainsDuplicateProductException(previous: $e);
        }

        return new Success("ProductUnionCreated", ['id' => $productUnion->id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->repo->listAll();
    }

    /**
     * @throws ProductUnionNotFoundException
     */
    public function getById(string $id): ProductUnion
    {
        $productUnion = $this->repo->findById($id);

        if (!$productUnion) {
            throw new ProductUnionNotFoundException();
        }

        return $productUnion;
    }

    /**
     * @throws ProductUnionNotFoundException
     * @throws ProductNotFoundException
     * @throws ProductUnionContainsDuplicateProductException
     */
    public function update(string $id, UpdateProductUnionRequestDto $data): Success
    {
        $productUnion = $this->repo->findById($id);
        if (!$productUnion) {
            throw new ProductUnionNotFoundException();
        }

        $productUnion->name = $data->name;

        $existingProducts = $productUnion->products->toArray();
        $existingProductIds = array_map(fn(ProductUnionProduct $pup) => $pup->product->id, $existingProducts);

        $toAdd = array_diff($data->productIds, $existingProductIds);
        $toRemoveIds = array_map(
            fn(ProductUnionProduct $pup) => $pup->id,
            array_filter($existingProducts, fn(ProductUnionProduct $pup) => !in_array($pup->product->id, $data->productIds))
        );

        try {
            if (!empty($toRemoveIds)) {
                $this->repo->removeProducts($toRemoveIds);
            }

            if (!empty($toAdd)) {
                $products = $this->factory->createProducts($productUnion, $toAdd);
                $this->repo->saveProducts($products);
            }

            $this->repo->save($productUnion, true);
        } catch (UniqueConstraintViolationException $e) {
            throw new ProductUnionContainsDuplicateProductException(previous: $e);
        }

        return new Success("ProductUnionUpdated");
    }
}
