<?php declare(strict_types=1);

namespace App\Modules\Pim\ProductUnion;

use Doctrine\ORM\EntityManagerInterface;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;
use App\Modules\Pim\Product\Product;

class Factory
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function create(string $name): ProductUnion
    {
        $productUnion = new ProductUnion();
        $productUnion->name = $name;

        return $productUnion;
    }

    /**
     * @param string[] $productIds
     * @return ProductUnionProduct[]
     * @throws ProductNotFoundException
     */
    public function createProducts(ProductUnion $productUnion, array $productIds): array
    {
        $entities = [];

        foreach ($productIds as $productId) {
            $product = new ProductUnionProduct();
            $product->productUnion = $productUnion;
            $existingProduct = $this->em->getRepository(Product::class)->find($productId);

            if (!$existingProduct) {
                throw new ProductNotFoundException();
            }

            $product->product = $existingProduct;
            $entities[] = $product;
        }

        return $entities;
    }
}
