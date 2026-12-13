<?php declare(strict_types=1);

namespace App\Modules\Account;

use App\Lib\ErrorResponseFactory;
use App\Modules\Account\Exception\InvalidCredentialsException;
use App\Modules\Account\Exception\JwtExpiredException;
use App\Modules\Account\Exception\JwtInvalidException;
use App\Modules\Account\Exception\JwtNotFoundException;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Replaces Lexik's {code,message} 401 bodies with the unified {"errors": ["<Identifier>"]} response.
 */
final class JWTFailureListener implements EventSubscriberInterface
{
    public function __construct(private ErrorResponseFactory $errorResponseFactory)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            Events::AUTHENTICATION_FAILURE => 'onAuthenticationFailure',
            Events::JWT_NOT_FOUND => 'onJwtNotFound',
            Events::JWT_INVALID => 'onJwtInvalid',
            Events::JWT_EXPIRED => 'onJwtExpired',
        ];
    }

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        $event->setResponse($this->errorResponseFactory->fromThrowable(
            new InvalidCredentialsException(previous: $event->getException()),
        ));
    }

    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse($this->errorResponseFactory->fromThrowable(
            new JwtNotFoundException(previous: $event->getException()),
        ));
    }

    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse($this->errorResponseFactory->fromThrowable(
            new JwtInvalidException(previous: $event->getException()),
        ));
    }

    public function onJwtExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse($this->errorResponseFactory->fromThrowable(
            new JwtExpiredException(previous: $event->getException()),
        ));
    }
}
