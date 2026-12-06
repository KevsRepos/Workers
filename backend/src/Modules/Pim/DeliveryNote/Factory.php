<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use App\Modules\Customer\Address\CustomerAddress;
use App\Modules\Customer\Customer;
use App\Modules\Pim\Product\Product;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteProductDto;
use Doctrine\Common\Collections\ArrayCollection;

class Factory {
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function createNewDeliveryNote(
        string $customerId,
        string $deliveryDate,
        ?string $pickupDate,
        bool $delivery,
        ?string $shortDescription = null,
        ?string $privateDescription = null,
        ?string $assignment = null,
        ?string $shippingAddressId = null,
        ?string $billingAddressId = null,
        ?int $adultGuests = null,
        ?int $childGuests = null,
        bool $callBefore = false,
    ): DeliveryNote {
        $deliveryNote = new DeliveryNote();

        $deliveryNote->customer = $this->em->getRepository(Customer::class)->find($customerId);
        $deliveryNote->deliveryDate = new DateTimeImmutable($deliveryDate);
        $deliveryNote->pickupDate = $pickupDate !== null ? new DateTimeImmutable($pickupDate) : null;
        $deliveryNote->delivery = $delivery;
        $deliveryNote->status = DeliveryNoteStatus::OPEN;
        $deliveryNote->shortDescription = $shortDescription;
        $deliveryNote->privateDescription = $privateDescription;
        $deliveryNote->assignment = $assignment;

        if ($shippingAddressId !== null) {
            $deliveryNote->shippingAddress = $this->em->getRepository(CustomerAddress::class)->find($shippingAddressId);
        }

        if ($billingAddressId !== null) {
            $deliveryNote->billingAddress = $this->em->getRepository(CustomerAddress::class)->find($billingAddressId);
        }

        $deliveryNote->adultGuests = $adultGuests;
        $deliveryNote->childGuests = $childGuests;
        $deliveryNote->callBefore = $callBefore;

        return $deliveryNote;
    }

    public function createDeliveryNote(
        string $id,
        ?string $customerId,
        ?string $deliveryDate,
        ?string $pickupDate,
        ?bool $delivery,
        ?bool $callBefore,
        ?DeliveryNoteStatus $status,
    ): DeliveryNote {
        $deliveryNote = new DeliveryNote();

        $deliveryNote->id = $id;

        if ($customerId !== null) {
            $deliveryNote->customer = $this->em->getRepository(Customer::class)->find($customerId);
        }
        if ($deliveryDate !== null) {
            $deliveryNote->deliveryDate = new DateTimeImmutable($deliveryDate);
        }
        if ($delivery !== null) {
            $deliveryNote->delivery = $delivery;
        }
        if ($status !== null) {
            $deliveryNote->status = $status;
        }

        return $deliveryNote;
    }

    /**
     * @param DeliveryNoteProductDto[] $deliveryNoteProducts
     * @return ArrayCollection<int, DeliveryNoteProduct>
     */
    public function createDeliveryNoteProducts(
        DeliveryNote $deliveryNote,
        array $deliveryNoteProducts,
    ): ArrayCollection {
        $entities = new ArrayCollection();

        foreach ($deliveryNoteProducts as $productDto) {
            $deliveryNoteProduct = new DeliveryNoteProduct();

            if ($productDto->id) {
                $deliveryNoteProduct = $this->em->getRepository(DeliveryNoteProduct::class)->findOneBy([
                    'id' => $productDto->id,
                    'deliveryNote' => $deliveryNote,
                ]);
                if (!$deliveryNoteProduct) {
                    // TODO: Log a warning here when a logger is available.
                    continue;
                }
            }

            $deliveryNoteProduct->deliveryNote = $deliveryNote;
            $deliveryNoteProduct->product = $this->em->getRepository(Product::class)->find($productDto->productId);
            $deliveryNoteProduct->quantity = $productDto->quantity;

            $entities->add($deliveryNoteProduct);
            // $entities[] = $deliveryNoteProduct;
        }

        return $entities;
    }

    /**
     * @param Dto\ReturnNoteEntryDto[] $returnNoteEntryDtos
     * @return ArrayCollection<int, ReturnNoteEntry>
     */
    public function createReturnNoteEntries(DeliveryNote $deliveryNote, array $returnNoteEntryDtos): ArrayCollection
    {
        $deliveryNoteProducts = [];
        foreach ($returnNoteEntryDtos as $dto) {
            foreach ($dto->deliveryNoteProductIds as $dnpId) {
                $dnp = $this->em->getRepository(DeliveryNoteProduct::class)->findOneBy([
                    'id' => $dnpId,
                    'deliveryNote' => $deliveryNote,
                ]);
                if (!$dnp) {
                    throw new \InvalidArgumentException('Delivery note product does not belong to this delivery note.');
                }

                $deliveryNoteProducts[$dnpId] = $dnp;
            }
        }

        $entries = new ArrayCollection();

        foreach ($returnNoteEntryDtos as $dto) {
            $entry = new ReturnNoteEntry();
            $entry->returnedTotal = $dto->returnedTotal;
            $entry->returnedTotalBottles = $dto->returnedTotalBottles;
            $entry->returnedFull = $dto->returnedFull;
            $entry->returnedFullBottles = $dto->returnedFullBottles;

            foreach ($dto->deliveryNoteProductIds as $dnpId) {
                $deliveryNoteProducts[$dnpId]->returnNoteEntry = $entry;
            }

            $entries->add($entry);
        }

        return $entries;
    }
}
