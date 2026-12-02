<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\AppWebTestCase;

class AuthenticationTest extends AppWebTestCase
{
    public function testRegistrationStoresHashedPasswordAndAllowsLogin(): void
    {
        $email = $this->uniqueEmail();
        $this->register($email);
        self::assertResponseRedirects('/connexion');

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);
        self::assertNotSame(self::PASSWORD, $user->getPassword());
        self::assertSame(['ROLE_USER'], $user->getRoles());

        $this->login($email, self::PASSWORD);
        $this->client->request('GET', '/compte');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('dl', $email);
    }

    public function testRegistrationRejectsExistingEmail(): void
    {
        $email = $this->uniqueEmail();
        $this->createUser($email);

        $this->register($email);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Un compte existe déjà');
        self::assertSame(1, $this->entityManager->getRepository(User::class)->count(['email' => $email]));
    }

    public function testRegistrationRejectsShortPassword(): void
    {
        $email = $this->uniqueEmail();
        $this->register($email, 'court');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(User::class)->count(['email' => $email]));
    }

    public function testAdminAreaRedirectsAnonymousVisitorsToLogin(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/connexion');
    }

    public function testAdminAreaIsForbiddenForClients(): void
    {
        $this->client->loginUser($this->createUser($this->uniqueEmail()));
        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminAreaIsAccessibleForAdministrators(): void
    {
        $this->client->loginUser($this->createUser($this->uniqueEmail(), ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
    }

    public function testDisabledAccountCannotLogIn(): void
    {
        $email = $this->uniqueEmail();
        $this->createUser($email, active: false);

        $this->login($email, self::PASSWORD);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-danger', 'désactivé');
        $this->client->request('GET', '/compte');
        self::assertResponseRedirects('/connexion');
    }

    public function testLoginIsRejectedWithoutValidCsrfToken(): void
    {
        $email = $this->uniqueEmail();
        $this->createUser($email);

        $this->client->request('POST', '/connexion', [
            '_username' => $email,
            '_password' => self::PASSWORD,
            '_csrf_token' => 'jeton-invalide',
        ]);

        $this->client->request('GET', '/compte');
        self::assertResponseRedirects('/connexion');
    }

    private function register(string $email, string $password = self::PASSWORD): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm("S'inscrire", [
            'registration_form[firstName]' => 'Test',
            'registration_form[lastName]' => 'Client',
            'registration_form[email]' => $email,
            'registration_form[plainPassword][first]' => $password,
            'registration_form[plainPassword][second]' => $password,
        ]);
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => $email, '_password' => $password]);
    }
}
