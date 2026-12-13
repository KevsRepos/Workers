<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote;

use App\Modules\Pim\DeliveryNote\Dto\CreateReturnNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\CreateDeliveryNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\UpdateDeliveryNoteRequestDto;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteProductsQuantitiesDto;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteProductResponseDto;
use App\Modules\Pim\DeliveryNote\Dto\DeliveryNoteResponseDto;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteIdMismatchException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteNotFoundException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteProductDoesNotBelongToDeliveryNoteException;
use App\Modules\Pim\DeliveryNote\Exception\DeliveryNoteProductNotFoundException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteDateException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteProductIdsException;
use App\Modules\Pim\DeliveryNote\Exception\InvalidDeliveryNoteStatusException;
use App\Modules\Pim\DeliveryNote\Repository;
use App\Lib\Success;
use App\Modules\Customer\Customer;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use App\Modules\Customer\Service as CustomerService;
use App\Modules\Customer\Address\CustomerAddress;
use App\Modules\Customer\Address\Dto\AddressResponseDto;
use App\Modules\Customer\Address\Exception\CustomerAddressDoesNotBelongToCustomerException;
use App\Modules\Customer\Address\Exception\CustomerAddressNotFoundException;
use App\Modules\Pim\Product\Exception\ProductNotFoundException;
use App\Modules\Pim\Product\Service as ProductService;
use App\Modules\Pim\ProductUnion\ProductUnionProduct;
use Doctrine\ORM\EntityManagerInterface;

final class Service {
    public function __construct(
        private Repository $repo,
        private Factory $factory,
        private CustomerService $customerService,
        private ProductService $productService,
        private EntityManagerInterface $em,
    ) {}

    /**
     * @throws DeliveryNoteNotFoundException
     */
    public function getById(string $id): DeliveryNoteResponseDto
    {
        return $this->createResponse($this->getDeliveryNote($id));
    }

    /**
     * @return DeliveryNoteResponseDto[]
     * @throws InvalidDeliveryNoteStatusException
     */
    public function listByStatus(int $status): array
    {
        $statusEnum = DeliveryNoteStatus::tryFrom($status);
        if (!$statusEnum) {
            throw new InvalidDeliveryNoteStatusException();
        }

        return array_map(
            fn(DeliveryNote $deliveryNote): DeliveryNoteResponseDto => $this->createResponse($deliveryNote),
            $this->repo->findByStatus($statusEnum),
        );
    }

    /**
     * @throws CustomerNotFoundException
     * @throws CustomerAddressNotFoundException
     * @throws CustomerAddressDoesNotBelongToCustomerException
     * @throws ProductNotFoundException
     * @throws InvalidDeliveryNoteDateException
     */
    public function save(CreateDeliveryNoteRequestDto $data): Success
    {
        $deliveryNote = $this->factory->createNewDeliveryNote(
            $data->customerId,
            $data->deliveryDate,
            $data->pickupDate,
            $data->delivery,
            $data->shortDescription,
            $data->privateDescription,
            $data->assignment,
            $data->shippingAddressId,
            $data->billingAddressId,
            $data->adultGuests,
            $data->childGuests,
            $data->callBefore,
        );

        $deliveryNoteId = $this->repo->saveDeliveryNote($deliveryNote, true);

        $deliveryNoteProducts = $this->factory->createDeliveryNoteProducts(
            $deliveryNote,
            $data->deliveryNoteProducts,
        );
        $this->repo->saveDeliveryNoteProducts($deliveryNoteProducts, true);

        return new Success("DeliveryNoteCreated", ['id' => $deliveryNoteId]);
    }

    /**
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteProductIdsException
     * @throws CustomerNotFoundException
     * @throws CustomerAddressNotFoundException
     * @throws CustomerAddressDoesNotBelongToCustomerException
     * @throws ProductNotFoundException
     * @throws InvalidDeliveryNoteDateException
     */
    public function update(string $id, UpdateDeliveryNoteRequestDto $data): Success
    {
        $deliveryNote = $this->getDeliveryNote($id);

        $existingProductIds = array_values(array_filter(array_map(
            static fn($product): ?string => $product->id,
            $data->deliveryNoteProducts,
        ), static fn(?string $id): bool => $id !== null));

        $productIds = array_merge($existingProductIds, $data->removedProductIds);

        $this->assertProductIdsBelongToDeliveryNote($deliveryNote, $productIds);

        if ($data->customerId) {
            $deliveryNote->customer = $this->customerService->getById($data->customerId);
        }

        if ($data->deliveryDate) {
            $deliveryNote->deliveryDate = $this->factory->parseDate($data->deliveryDate);
        }

        if ($data->pickupDate) {
            $deliveryNote->pickupDate = $this->factory->parseDate($data->pickupDate);
        }

        if ($data->delivery !== null) {
            $deliveryNote->delivery = $data->delivery;
        }

        if ($data->status !== null) {
            $deliveryNote->status = $data->status;
        }

        $deliveryNote->shortDescription = $data->shortDescription;
        $deliveryNote->privateDescription = $data->privateDescription;
        $deliveryNote->assignment = $data->assignment;
        $deliveryNote->adultGuests = $data->adultGuests;
        $deliveryNote->childGuests = $data->childGuests;
        $deliveryNote->callBefore = $data->callBefore;

        if ($data->shippingAddressId) {
            $deliveryNote->shippingAddress = $this->factory->findAddressOfCustomer($data->shippingAddressId, $deliveryNote->customer);
        } elseif($data->shippingAddressId === null) {
            $deliveryNote->shippingAddress = null;
        }

        if ($data->billingAddressId) {
            $deliveryNote->billingAddress = $this->factory->findAddressOfCustomer($data->billingAddressId, $deliveryNote->customer);
        } elseif($data->billingAddressId === null) {
            $deliveryNote->billingAddress = null;
        }

        if ($data->deliveryNoteProducts) {
            // $deliveryNote->deliveryNoteProducts = $data->deliveryNoteProducts;
            $deliveryNote->deliveryNoteProducts = $this->factory->createDeliveryNoteProducts(
                $deliveryNote,
                $data->deliveryNoteProducts,
            );
            // $this->repo->saveDeliveryNoteProducts($deliveryNoteProducts, true);
        }

        if ($data->removedProductIds) {
            $this->repo->removeDeliveryNoteProducts($deliveryNote, $data->removedProductIds);
        }

        $this->repo->saveDeliveryNote($deliveryNote, true);

        return new Success("DeliveryNoteUpdated", ['id' => $id]);
    }

    /**
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteStatusException
     */
    public function updateStatus(string $id, int $status): Success
    {
        $deliveryNote = $this->getDeliveryNote($id);

        $statusEnum = DeliveryNoteStatus::tryFrom($status);
        if (!$statusEnum) {
            throw new InvalidDeliveryNoteStatusException();
        }

        $deliveryNote->status = $statusEnum;

        $this->repo->saveDeliveryNote($deliveryNote, true);

        return new Success("StatusUpdated");
    }

    /**
     * @throws DeliveryNoteIdMismatchException
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteProductIdsException
     * @throws DeliveryNoteProductDoesNotBelongToDeliveryNoteException
     */
    public function createReturnNote(string $deliveryNoteId, CreateReturnNoteRequestDto $data): Success
    {
        if ($data->deliveryNoteId !== $deliveryNoteId) {
            throw new DeliveryNoteIdMismatchException();
        }

        $deliveryNote = $this->getDeliveryNote($deliveryNoteId);

        $productIds = [];
        foreach ($data->returnNoteEntries as $entry) {
            $productIds = array_merge($productIds, $entry->deliveryNoteProductIds);
        }

        $this->assertProductIdsBelongToDeliveryNote($deliveryNote, $productIds);

        $entries = $this->factory->createReturnNoteEntries($deliveryNote, $data->returnNoteEntries);

        $deliveryNote->status = DeliveryNoteStatus::RETURNED;

        $this->repo->saveReturnNoteEntries($entries, false);
        $this->repo->saveDeliveryNote($deliveryNote, true);

        return new Success("ReturnNoteCreated", ['id' => $data->deliveryNoteId]);
    }

    /**
     * @return array<string, mixed>
     * @throws DeliveryNoteNotFoundException
     */
    public function getReturnUnions(string $deliveryNoteId): array
    {
        $deliveryNote = $this->getDeliveryNote($deliveryNoteId);

        $products = [];
        foreach ($deliveryNote->deliveryNoteProducts as $dnp) {
            $products[] = $dnp->product;
        }

        $productUnionMap = [];

        if (!empty($products)) {
            $unionProducts = $this->em->getRepository(ProductUnionProduct::class)
                ->findBy(['product' => $products]);

            foreach ($unionProducts as $pup) {
                $productUnionMap[$pup->product->id] = $pup->productUnion;
            }
        }

        $unionEntries = [];
        $standalone = [];

        foreach ($deliveryNote->deliveryNoteProducts as $dnp) {
            $productId = $dnp->product->id;
            $product = $this->productService->createProductResponse($dnp->product);
            $returnNoteEntry = $this->createReturnNoteEntryResponse($dnp->returnNoteEntry);

            if (isset($productUnionMap[$productId])) {
                $union = $productUnionMap[$productId];
                if (!isset($unionEntries[$union->id])) {
                    $unionEntries[$union->id] = [
                        'name' => $union->name,
                        'isUnion' => true,
                        'quantity' => 0,
                        'unit' => $product->unit,
                        'rentable' => $product->rentable,
                        'quantityInCrate' => $product->quantityInCrate,
                        'deposit' => $product->deposit,
                        'deliveryNoteProductIds' => [],
                        'returnNoteEntry' => $returnNoteEntry,
                    ];
                }
                $unionEntries[$union->id]['quantity'] += $dnp->quantity;
                $unionEntries[$union->id]['deliveryNoteProductIds'][] = $dnp->id;
            } else {
                $standalone[] = [
                    'name' => $product->name,
                    'isUnion' => false,
                    'quantity' => $dnp->quantity,
                    'unit' => $product->unit,
                    'rentable' => $product->rentable,
                    'quantityInCrate' => $product->quantityInCrate,
                    'deposit' => $product->deposit,
                    'deliveryNoteProductIds' => [$dnp->id],
                    'returnNoteEntry' => $returnNoteEntry,
                ];
            }
        }

        return [
            'deliveryNote' => $this->createResponse($deliveryNote),
            'returnUnions' => array_merge(array_values($unionEntries), $standalone),
        ];
    }

    private function createResponse(DeliveryNote $deliveryNote): DeliveryNoteResponseDto
    {
        $customer = $deliveryNote->customer;

        return new DeliveryNoteResponseDto(
            $deliveryNote->id,
            $this->customerService->createCustomerResponse($customer),
            $deliveryNote->deliveryDate,
            $deliveryNote->pickupDate,
            $deliveryNote->delivery,
            $deliveryNote->status,
            $deliveryNote->shortDescription,
            $deliveryNote->privateDescription,
            $deliveryNote->assignment,
            $this->createAddressResponse($deliveryNote->shippingAddress, $customer),
            $this->createAddressResponse($deliveryNote->billingAddress, $customer),
            $deliveryNote->adultGuests,
            $deliveryNote->childGuests,
            $deliveryNote->callBefore,
            array_values(array_map(
                fn(DeliveryNoteProduct $dnp): DeliveryNoteProductResponseDto => new DeliveryNoteProductResponseDto(
                    $dnp->id,
                    $dnp->quantity,
                    $this->productService->createProductResponse($dnp->product),
                    $this->createReturnNoteEntryResponse($dnp->returnNoteEntry),
                ),
                $deliveryNote->deliveryNoteProducts->toArray(),
            )),
        );
    }

    private function createAddressResponse(?CustomerAddress $address, Customer $customer): ?AddressResponseDto
    {
        if (!$address) {
            return null;
        }

        return new AddressResponseDto(
            $address->id,
            $address->street,
            $address->houseNumber,
            $address->postalCode,
            $address->city,
            $address->country,
            $address->id === $customer->defaultShippingAddress?->id,
            $address->id === $customer->defaultBillingAddress?->id,
        );
    }

    /**
     * @return array{id: string|null, returnedTotal: int|null, returnedTotalBottles: int|null, returnedFull: int|null, returnedFullBottles: int|null}|null
     */
    private function createReturnNoteEntryResponse(?ReturnNoteEntry $entry): ?array
    {
        return $entry ? [
            'id' => $entry->id,
            'returnedTotal' => $entry->returnedTotal,
            'returnedTotalBottles' => $entry->returnedTotalBottles,
            'returnedFull' => $entry->returnedFull,
            'returnedFullBottles' => $entry->returnedFullBottles,
        ] : null;
    }

    /**
     * @throws DeliveryNoteNotFoundException
     * @throws InvalidDeliveryNoteProductIdsException
     * @throws DeliveryNoteProductNotFoundException
     */
    function updateProductQuantities(string $deliveryNoteId, DeliveryNoteProductsQuantitiesDto $dto): Success
    {
        $deliveryNote = $this->getDeliveryNote($deliveryNoteId);

        $productIds = array_map(static fn($product): ?string => $product->id, $dto->products);

        $this->assertProductIdsBelongToDeliveryNote($deliveryNote, $productIds);

        foreach ($dto->products as $dnp) {
            $deliveryNoteProduct = $this->em->getRepository(DeliveryNoteProduct::class)->findOneBy([
                'id' => $dnp->id,
                'deliveryNote' => $deliveryNote,
            ]);
            if (!$deliveryNoteProduct) {
                throw new DeliveryNoteProductNotFoundException();
            }

            $deliveryNoteProduct->quantity = $dnp->quantity;
            $this->em->persist($deliveryNoteProduct);
        }

        $this->em->flush();

        return new Success("ProductQuantitiesUpdated", ['id' => $deliveryNoteId]);
    }

    /**
     * @throws DeliveryNoteNotFoundException
     */
    private function getDeliveryNote(string $id): DeliveryNote
    {
        $deliveryNote = $this->repo->findById($id);
        if (!$deliveryNote) {
            throw new DeliveryNoteNotFoundException();
        }

        return $deliveryNote;
    }

    /**
     * The ids have to be set, unique and every one of them has to belong to the delivery note.
     *
     * @param array<string|null> $productIds
     * @throws InvalidDeliveryNoteProductIdsException
     */
    private function assertProductIdsBelongToDeliveryNote(DeliveryNote $deliveryNote, array $productIds): void
    {
        if (in_array(null, $productIds, true)) {
            throw new InvalidDeliveryNoteProductIdsException();
        }

        if (count($productIds) !== count(array_unique($productIds))) {
            throw new InvalidDeliveryNoteProductIdsException();
        }

        if (count($this->repo->findDeliveryNoteProducts($deliveryNote, $productIds)) !== count($productIds)) {
            throw new InvalidDeliveryNoteProductIdsException();
        }
    }
}
