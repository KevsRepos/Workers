<?php declare(strict_types=1);

namespace App\Lib;

use App\Lib\Exception\UnauthenticatedException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class JWTExtractor {
    public function __construct(private TokenStorageInterface $tokenStorage, private JWTTokenManagerInterface $jwtManager)
    {}

    /**
     * @throws UnauthenticatedException
     */
    public function getUserId(): string
    {
        $token = $this->tokenStorage->getToken();

        if ($token === null) {
            throw new UnauthenticatedException();
        }

        $decodedJwtToken = $this->jwtManager->decode($token);
        $id = is_array($decodedJwtToken) ? ($decodedJwtToken['id'] ?? null) : null;

        if (!is_string($id) || $id === '') {
            throw new UnauthenticatedException();
        }

        return $id;
    }
}
