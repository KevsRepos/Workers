<?php declare(strict_types=1);

namespace App\Modules\Account\RefreshToken;

use App\Modules\Account\RefreshToken\Service;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenExpiredException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenInvalidException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenMissingException;

class Controller extends AbstractController {
    /**
     * @throws AccountNotFoundException
     * @throws RefreshTokenExpiredException
     * @throws RefreshTokenInvalidException
     * @throws RefreshTokenMissingException
     */
    #[Route(path: '/refresh-token', methods: [Request::METHOD_GET])]
    public function refreshToken(Service $refreshTokenService, Request $request): Response
    {
        $response = new Response();

        $refreshTokenService->createRefreshToken($request, $response);

        return $response;
    }

    /**
     * @throws RefreshTokenMissingException
     */
    #[Route(path: '/logout', methods: [Request::METHOD_GET])]
    public function logout(Service $service, Request $request): JsonResponse
    {
        $service->logUserOut($request);

        return new JsonResponse([]);
    }
}
