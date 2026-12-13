<?php declare(strict_types=1);

namespace App\Lib\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\ConversionException;
use Symfony\Bridge\Doctrine\Types\AbstractUidType;
use Symfony\Component\Uid\Uuid;

/**
 * Same as Symfony's UuidType, but an id that is not a valid UUID can never exist in the database.
 * Instead of failing with a ConversionException (-> 500), it is bound as NULL, matches no row
 * and the usual "<Entity>NotFound" handling takes over.
 */
final class LenientUuidType extends AbstractUidType
{
    public const NAME = 'uuid';

    public function getName(): string
    {
        return self::NAME;
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        try {
            return parent::convertToDatabaseValue($value, $platform);
        } catch (ConversionException) {
            return null;
        }
    }

    protected function getUidClass(): string
    {
        return Uuid::class;
    }
}
