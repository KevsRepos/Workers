<?php declare(strict_types=1);

namespace App\Modules\Pim\Product;

use App\Modules\Pim\Product\ProductUnit;

use Doctrine\ORM\EntityManagerInterface;
use App\Modules\Pim\Deposit\Deposit;
use App\Modules\Pim\Deposit\Exception\DepositNotFoundException;

class Factory {
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    /**
     * @throws DepositNotFoundException
     */
    public function create(
        string $name,
        ?int $salesPrice,
        ?string $depositId,
        // bool $bundable = false,
        bool $sellable,
        bool $rentable,
        ?int $quantityInCrate,
        ProductUnit $unit
    ): Product {
        $product = new Product();
        $product->name = $name;
        $product->salesPrice = $salesPrice;

        $product->deposit = $this->findDeposit($depositId);

        // $product->bundable = $bundable;
        $product->sellable = $sellable;
        $product->rentable = $rentable;
        $product->quantityInCrate = $quantityInCrate;
        $product->unit = $unit;
        return $product;
    }

    /**
     * @throws DepositNotFoundException
     */
    public function findDeposit(?string $depositId): ?Deposit
    {
        if (!$depositId) {
            return null;
        }

        return $this->em->getRepository(Deposit::class)->find($depositId)
            ?? throw new DepositNotFoundException();
    }
}