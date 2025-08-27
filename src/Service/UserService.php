<?php

namespace App\Service;

use App\Dto\UserDto;
use App\Entity\User;
use App\Exception\UserRegistrationException;
use App\Repository\UserRepository;

class UserService
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function createUser(UserDto $userRequest): User
    {
        if ($this->userRepository->findOneBy(['email' => $userRequest->email])) {
            throw new UserRegistrationException ('User already exists');
        }

        $user = new User();
        $user->setFirstName($userRequest->firstName);
        $user->setLastName($userRequest->lastName);
        $user->setEmail($userRequest->email);
        $user->setPassword($this->hashPassword($userRequest->password));

        $this->userRepository->add($user);

        return $user;
    }

    public function getUser(int $id): ?User
    {
        return $this->userRepository->find($id);
    }

    public function getUsers(): array
    {
        return $this->userRepository->findAll();
    }

    private function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
