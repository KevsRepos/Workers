<?php declare(strict_types=1);

namespace App\Modules\Customer\Dto;

use App\Modules\Customer\Constraint\PersonOrCompany;
use App\Modules\Customer\Address\Dto\CreateCustomerAddressRequestDto;
use Symfony\Component\Validator\Constraints as Assert;

#[PersonOrCompany]
class CreateCustomerRequestDto
{
    #[Assert\Length(min: 2, max: 255, minMessage: "FirstNameTooShort", maxMessage: "FirstNameTooLong")]
    public ?string $firstName = null;

    #[Assert\Length(min: 2, max: 255, minMessage: "SurnameTooShort", maxMessage: "SurnameTooLong")]
    public ?string $surname = null;

    #[Assert\Length(min: 2, max: 255, minMessage: "CompanyNameTooShort", maxMessage: "CompanyNameTooLong")]
    public ?string $companyName = null;

    #[Assert\Email(message: "CustomerEmailNotValid")]
    #[Assert\Length(min: 2, max: 255, minMessage: "EmailTooShort", maxMessage: "EmailTooLong")]
    public ?string $email = null;

    #[Assert\Length(min: 2, max: 255, minMessage: "PhoneTooShort", maxMessage: "PhoneTooLong")]
    public ?string $phone = null;

    /** @var CreateCustomerAddressRequestDto[] */
    #[Assert\Valid]
    public array $addresses = [];
}
