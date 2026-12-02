<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class AppWebTestCase extends WebTestCase
{
    protected const PASSWORD = 'motdepasse-test';

    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->entityManager->getConnection();
        foreach (['order_item', 'customer_order', 'product', 'category', 'address', 'discount_code', 'users'] as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
        }
    }

    protected function uniqueEmail(): string
    {
        return uniqid('client-', true).'@example.com';
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(?string $email = null, array $roles = [], bool $active = true): User
    {
        $user = (new User())
            ->setEmail($email ?? $this->uniqueEmail())
            ->setFirstName('Test')
            ->setLastName('Client')
            ->setRoles($roles)
            ->setActive($active);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, self::PASSWORD));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    protected function loginAsAdmin(): User
    {
        $admin = $this->createUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        return $admin;
    }
}
