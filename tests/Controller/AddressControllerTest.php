<?php

namespace App\Tests\Controller;

use App\Entity\Address;
use App\Entity\User;
use App\Tests\AppWebTestCase;

class AddressControllerTest extends AppWebTestCase
{
    public function testClientCanAddEditAndDeleteAnAddress(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/compte/adresses/ajouter');
        $this->client->submitForm('Enregistrer', [
            'address[recipientName]' => 'Test Client',
            'address[street]' => '5 avenue Habib Bourguiba',
            'address[city]' => 'Tunis',
            'address[postalCode]' => '1000',
            'address[phone]' => '71123456',
        ]);
        self::assertResponseRedirects('/compte/adresses');

        $address = $this->entityManager->getRepository(Address::class)->findOneBy(['user' => $user]);
        self::assertNotNull($address);
        self::assertSame('Tunis', $address->getCity());

        $this->client->request('GET', '/compte/adresses/'.$address->getId().'/modifier');
        $this->client->submitForm('Enregistrer', ['address[city]' => 'Sfax']);
        self::assertResponseRedirects('/compte/adresses');

        $this->client->followRedirect();
        self::assertSelectorTextContains('.card-body', 'Sfax');

        $this->client->submitForm('Supprimer');
        self::assertResponseRedirects('/compte/adresses');
        self::assertSame(0, $this->entityManager->getRepository(Address::class)->count(['user' => $user]));
    }

    public function testInvalidAddressIsRejected(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/compte/adresses/ajouter');
        $this->client->submitForm('Enregistrer', [
            'address[recipientName]' => 'Test Client',
            'address[street]' => '5 avenue Habib Bourguiba',
            'address[city]' => 'Tunis',
            'address[postalCode]' => 'abc',
            'address[phone]' => '71123456',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(Address::class)->count(['user' => $user]));
    }

    public function testClientCannotSeeEditOrDeleteAnotherClientsAddress(): void
    {
        $owner = $this->createUser();
        $address = $this->createAddress($owner);
        $addressId = $address->getId();

        $this->client->loginUser($this->createUser());

        $crawler = $this->client->request('GET', '/compte/adresses');
        self::assertStringNotContainsString('Rue du propriétaire', $crawler->filter('main')->text());

        $this->client->request('GET', '/compte/adresses/'.$addressId.'/modifier');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/compte/adresses/'.$addressId.'/supprimer');
        self::assertResponseStatusCodeSame(404);

        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->getRepository(Address::class)->find($addressId));
    }

    public function testDeleteRequiresValidCsrfToken(): void
    {
        $user = $this->createUser();
        $addressId = $this->createAddress($user)->getId();
        $this->client->loginUser($user);

        $this->client->request('POST', '/compte/adresses/'.$addressId.'/supprimer', ['_token' => 'jeton-invalide']);

        self::assertResponseStatusCodeSame(403);
        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->getRepository(Address::class)->find($addressId));
    }

    public function testAddressesRequireLogin(): void
    {
        $this->client->request('GET', '/compte/adresses');
        self::assertResponseRedirects('/connexion');
    }

    private function createAddress(User $user): Address
    {
        $address = (new Address())
            ->setUser($user)
            ->setRecipientName('Propriétaire')
            ->setStreet('Rue du propriétaire')
            ->setCity('Sousse')
            ->setPostalCode('4000')
            ->setPhone('73000000');
        $this->entityManager->persist($address);
        $this->entityManager->flush();

        return $address;
    }
}
