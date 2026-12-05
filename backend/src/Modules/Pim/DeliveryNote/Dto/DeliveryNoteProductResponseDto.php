<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\Dto;

use App\Modules\Pim\Product\Dto\ProductDetailResponseDto;

readonly final class DeliveryNoteProductResponseDto
{
    public function __construct(
        public string $id,
        public ?float $quantity,
        public ProductDetailResponseDto $product,
        public ?array $returnNoteEntry,
    ) {}
}
