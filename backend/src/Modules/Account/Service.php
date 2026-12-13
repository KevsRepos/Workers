<?php declare(strict_types=1);

namespace App\Modules\Account;
use App\Modules\Account\DTO\UpdateAccountRequestDto;
use App\Modules\Account\DTO\ChangePasswordRequestDto;
use App\Modules\Account\DTO\CreateAccountRequestDto;
use App\Modules\Account\Exception\AccountEmailAlreadyExistsException;
use App\Modules\Account\Exception\AccountNotFoundException;
use App\Modules\Account\Exception\OldPasswordInvalidException;
use App\Modules\Account\Exception\PasswordsDoNotMatchException;
use App\Modules\Account\Repository;
use App\Modules\Account\Factory;
use App\Lib\Success;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Lib\JWTExtractor;

final class Service {
    public function __construct(
        private Repository $repo,
        private Factory $account,
        private UserPasswordHasherInterface $hasher,
        private JWTExtractor $jwtExtractor,
    ){}

    /**
     * @throws AccountEmailAlreadyExistsException
     */
    public function save(CreateAccountRequestDto $data): Success
    {
        $account = $this->account->create(
            $data->emailAddress,
            $data->firstName,
            $data->surname
        );

        $hashedPassword = $this->hasher->hashPassword(
            $account,
            $data->password
        );

        $account->password = $hashedPassword;

        try {
            $this->repo->save($account, true);
        } catch (UniqueConstraintViolationException $e) {
            throw new AccountEmailAlreadyExistsException(previous: $e);
        }

        return new Success("AccountCreated");
    }

    /**
     * @throws AccountNotFoundException
     * @throws AccountEmailAlreadyExistsException
     */
    public function update(UpdateAccountRequestDto $data): Success
    {
        $account = $this->getAccountByAuthId();

        !empty($data->emailAddress) && $account->emailAddress = $data->emailAddress;
        !empty($data->firstName) && $account->firstName = $data->firstName;
        !empty($data->surname) && $account->surname = $data->surname;

        if(!empty($data->password)) {
            $hashedPassword = $this->hasher->hashPassword(
                $account,
                $data->password
            );

            $account->password = $hashedPassword;
        }

        try {
            $this->repo->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw new AccountEmailAlreadyExistsException(previous: $e);
        }

        return new Success("AccountUpdated");
    }

    /**
     * @throws AccountNotFoundException
     */
    public function getAccountByAuthId(): Account
    {
        $account = $this->repo->findOneBy(
            ['id' => $this->jwtExtractor->getUserId()]
        );

        if (!$account) {
            throw new AccountNotFoundException();
        }

        return $account;
    }

    /**
     * @throws AccountNotFoundException
     * @throws OldPasswordInvalidException
     * @throws PasswordsDoNotMatchException
     */
    public function changePassword(ChangePasswordRequestDto $data): Success
    {
        $account = $this->getAccountByAuthId();

        if (!$this->hasher->isPasswordValid($account, $data->oldPassword)) {
            throw new OldPasswordInvalidException();
        }

        if ($data->newPassword !== $data->confirmNewPassword) {
            throw new PasswordsDoNotMatchException();
        }

        $account->password = $this->hasher->hashPassword($account, $data->newPassword);

        $this->repo->flush();

        return new Success("PasswordChanged");
    }

    /**
     * @throws AccountNotFoundException
     */
    public function getAccountById(string $accountId): Account
    {
        $account = $this->repo->find($accountId);

        if (!$account) {
            throw new AccountNotFoundException();
        }

        return $account;
    }
}
