<?php declare(strict_types=1);

namespace App\Modules\Account;

use App\Lib\Exception\InvalidRequestException;
use App\Modules\Account\DTO\AccountDataResponseDto;
use App\Modules\Account\DTO\ChangePasswordRequestDto;
use App\Modules\Account\Service;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\Account\Exception\OldPasswordInvalidException;
use App\Modules\Account\Exception\PasswordsDoNotMatchException;

class Controller extends AbstractController {
    // #[Route(path: '/register', methods: [Request::METHOD_POST])]
    // public function createAccount(
    //     #[MapRequestPayload] CreateAccountRequestDto $dto,
    //     Service $accountService
    // ): JsonResponse
    // {
    //     $response = $accountService->save($dto);

    //     return new JsonResponse($response->getMessage(), $response->getCode());
    // }

	/**
	 * Symfony's json_login handles valid login requests before this method runs.
	 * Make a POST request against /login with the properties 'username' and 'password' in the json.
	 * The method is only reached when the request was not a JSON login request.
	 *
	 * @throws InvalidRequestException
	 */
	#[Route(path: '/login', methods: [Request::METHOD_POST])]
    public function login(): void
    {
        throw new InvalidRequestException();
    }

    // #[Route(path: "/account", methods: [Request::METHOD_PUT])]
    // public function updateAccountData(
    //     #[MapRequestPayload] UpdateAccountRequestDto $dto,
    //     Service $accountService
    // ): JsonResponse
    // {
    //     if (
    //         empty($dto->emailAddress) &&
    //         empty($dto->firstName) &&
    //         empty($dto->surname) &&
    //         empty($dto->password)
    //     ) {
    //         return new JsonResponse("NoDataProvided", 400);
    //     }
    //     $response = $accountService->update($dto);
    //     return new JsonResponse($response->getMessage(), $response->getCode());
    // }

    /**
     * @throws AccountNotFoundException
     * @throws OldPasswordInvalidException
     * @throws PasswordsDoNotMatchException
     */
    #[Route(path: '/account/change-password', methods: [Request::METHOD_POST])]
    public function changePassword(#[MapRequestPayload] ChangePasswordRequestDto $dto, Service $accountService): JsonResponse
    {
        $response = $accountService->changePassword($dto);

        return new JsonResponse($response->getMessage(), $response->getCode());
    }

    /**
     * @throws AccountNotFoundException
     */
    #[Route(path: '/account/my', methods: [Request::METHOD_GET])]
    public function getAccountData(Service $accountService): JsonResponse
    {
        $account = $accountService->getAccountByAuthId();

        $response = new AccountDataResponseDto(
            $account->emailAddress,
            $account->firstName,
            $account->surname,
            $account->createdAt,
            $account->updatedAt
        );

        return new JsonResponse($response);
    }
}
