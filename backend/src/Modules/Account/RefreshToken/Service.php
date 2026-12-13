<?php declare(strict_types=1);

namespace App\Modules\Account\RefreshToken;

use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenExpiredException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenInvalidException;
use App\Modules\Account\RefreshToken\Exception\RefreshTokenMissingException;
use App\Modules\Account\RefreshToken\Repository;
use App\Modules\Account\Service as AccountService;
use DateTimeImmutable;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface as JWTManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\Security\Core\User\UserInterface;

final class Service {
    private const ROTATION_GRACE_SECONDS = 30;

    public function __construct(

        private Repository $repo,
        private AccountService $accountService,
        private JWTManager $jwtManager,
        #[Autowire('%lexik_jwt_authentication.token_ttl%')] private int $jwtTtl,
    ){}

    /**
     * @throws RefreshTokenMissingException
     */
    public function logUserOut(Request $request): true
    {
        $cookieRefreshToken = $request->cookies->get('refresh_token');

        if(!$cookieRefreshToken) {
            throw new RefreshTokenMissingException();
        }

        $currentRefreshToken = $this->retrieveRefreshToken($cookieRefreshToken);

        if($currentRefreshToken) {
            $this->deleteOldToken($currentRefreshToken);
        }

        return true;
    }

    public function retrieveRefreshToken(string $token): ?RefreshToken
    {
        return $this->repo->findByToken($token);
    }

    private function deleteOldToken(RefreshToken $oldToken): void
    {
        $this->repo->remove($oldToken, true);
    }

    public function deleteExpiredTokens(string $accountId): void
    {
        $this->repo->deleteExpiredByAccountId($accountId);
    }

    /**
     * Rotated tokens stay valid for a short grace period, so parallel requests
     * that were sent with the same refresh token do not log the user out.
     */
    private function retireToken(RefreshToken $oldToken, DateTimeImmutable $now): void
    {
        $graceEnd = $now->modify(sprintf('+%d seconds', self::ROTATION_GRACE_SECONDS));

        if($oldToken->expires > $graceEnd) {
            $oldToken->expires = $graceEnd;
            $this->repo->save($oldToken, true);
        }
    }

    /**
     * @throws RefreshTokenMissingException
     * @throws RefreshTokenInvalidException
     * @throws RefreshTokenExpiredException
     * @throws AccountNotFoundException
     */
    public function createRefreshToken(Request $request, Response $response): string
    {
        $cookieRefreshToken = $request->cookies->get('refresh_token');

        if(!$cookieRefreshToken) {
            throw new RefreshTokenMissingException();
        }

        $currentRefreshToken = $this->retrieveRefreshToken($cookieRefreshToken);

        if(!$currentRefreshToken) {
            throw new RefreshTokenInvalidException();
        }

        $now = new DateTimeImmutable();

        if($currentRefreshToken->expires <= $now) {
            $this->deleteOldToken($currentRefreshToken);

            throw new RefreshTokenExpiredException();
        }

        $token = $this->saveRefreshToken($currentRefreshToken->account->id);

        $this->retireToken($currentRefreshToken, $now);

        $this->setRefreshTokenInHttpOnlyCookie($response, $token);

        $this->createJWTHttpOnlyCookie($response, $currentRefreshToken->account);

        return $token;
    }
    
    /**
     * @throws AccountNotFoundException
     */
    public function saveRefreshToken(string $accountId): string
    {
        $token = bin2hex(random_bytes(32));
        
        $refreshToken = new RefreshToken();

        $refreshToken->account = $this->accountService->getAccountById($accountId);

        $refreshToken->token =  $token;

        $refreshToken->expires = new DateTimeImmutable('+7 days');

        $this->repo->save($refreshToken, true);

        return $token;
    }

    public function setRefreshTokenInHttpOnlyCookie(Response $response, string $refreshToken): void
    {
        // Implementation for setting the refresh token in an HTTP-only cookie
        $response->headers->setCookie(
            Cookie::create('refresh_token')
                ->withValue($refreshToken)
                ->withHttpOnly(true)
                ->withSecure(true)
                ->withSameSite(Cookie::SAMESITE_LAX)
                ->withPath('/')
                ->withExpires(new \DateTimeImmutable('+7 days'))
        );
    }

    public function createJWTHttpOnlyCookie(Response $response, UserInterface $user): Response
    {
        $accessToken = $this->jwtManager->create($user);

        $response->headers->setCookie(
            Cookie::create('jwt_token')
                ->withValue($accessToken)
                ->withHttpOnly(true)
                ->withSecure(true)
                ->withSameSite('lax')
                ->withPath('/')
                ->withExpires(new \DateTimeImmutable(sprintf('+%d seconds', $this->jwtTtl)))
        );

        return $response;
    }
}