<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use App\Modules\Customer\Address\CustomerAddress;
use App\Modules\Customer\Address\Exception\CustomerAddressDoesNotBelongToCustomerException;
use App\Modules\Customer\Address\Exception\CustomerAddressNotFoundException;
use App\Modules\Customer\Customer;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;
use App\Modules\Pim\Product\Product;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteProductDto;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteProductDoesNotBelongToDeliveryNoteException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteDateException;
use Doctrine\Common\Collections\ArrayCollection;

class Factory {
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    /**
     * @throws CustomerNotFoundException
     * @throws CustomerAddressNotFoundException
     * @throws CustomerAddressDoesNotBelongToCustomerException
     * @throws InvalidDeliveryNoteDateException
     */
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

        $deliveryNote->customer = $this->em->getRepository(Customer::class)->find($customerId)
            ?? throw new CustomerNotFoundException();
        $deliveryNote->deliveryDate = $this->parseDate($deliveryDate);
        $deliveryNote->pickupDate = $pickupDate !== null ? $this->parseDate($pickupDate) : null;
        $deliveryNote->delivery = $delivery;
        $deliveryNote->status = DeliveryNoteStatus::OPEN;
        $deliveryNote->shortDescription = $shortDescription;
        $deliveryNote->privateDescription = $privateDescription;
        $deliveryNote->assignment = $assignment;

        if ($shippingAddressId !== null) {
            $deliveryNote->shippingAddress = $this->findAddressOfCustomer($shippingAddressId, $deliveryNote->customer);
        }

        if ($billingAddressId !== null) {
            $deliveryNote->billingAddress = $this->findAddressOfCustomer($billingAddressId, $deliveryNote->customer);
        }

        $deliveryNote->adultGuests = $adultGuests;
        $deliveryNote->childGuests = $childGuests;
        $deliveryNote->callBefore = $callBefore;

        return $deliveryNote;
    }

    /**
     * @throws InvalidDeliveryNoteDateException
     */
    public function parseDate(string $date): DateTimeImmutable
    {
        // date_create_immutable() returns false on malformed input instead of throwing
        return date_create_immutable($date)
            ?: throw new InvalidDeliveryNoteDateException();
    }

    /**
     * @throws CustomerAddressNotFoundException
     * @throws CustomerAddressDoesNotBelongToCustomerException
     */
    public function findAddressOfCustomer(string $addressId, Customer $customer): CustomerAddress
    {
        $address = $this->em->getRepository(CustomerAddress::class)->find($addressId)
            ?? throw new CustomerAddressNotFoundException();

        if ($address->customer->id !== $customer->id) {
            throw new CustomerAddressDoesNotBelongToCustomerException();
        }

        return $address;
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
     * @throws ProductNotFoundException
     */
    public function createDeliveryNoteProducts(
        DeliveryNote $deliveryNote,
        array $deliveryNoteProducts,
    ): ArrayCollection {
        $entities = new ArrayCollection();

        $position = 1;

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
            $deliveryNoteProduct->product = $this->em->getRepository(Product::class)->find($productDto->productId)
                ?? throw new ProductNotFoundException();
            $deliveryNoteProduct->quantity = $productDto->quantity;

            $deliveryNoteProduct->position = $position++;

            $entities->add($deliveryNoteProduct);
            // $entities[] = $deliveryNoteProduct;
        }

        return $entities;
    }

    /**
     * @param Dto\ReturnNoteEntryDto[] $returnNoteEntryDtos
     * @return ArrayCollection<int, ReturnNoteEntry>
     * @throws DeliveryNoteProductDoesNotBelongToDeliveryNoteException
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
                    throw new DeliveryNoteProductDoesNotBelongToDeliveryNoteException();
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
