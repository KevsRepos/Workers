<?php declare(strict_types=1);

namespace App\Modules\Pim\Product\Dto;

use App\Modules\Pim\Product\ProductUnit;
use DateTimeImmutable;

readonly final class ProductDetailResponseDto
{
    /**
     * @param array{id: string|null, singleAmount: int, crateAmount: int|null}|null $deposit
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?int $salesPrice,
        public bool $sellable,
        public bool $rentable,
        public ?int $quantityInCrate,
        public ?array $deposit,
        public ProductUnit $unit,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt
    ){}
}
