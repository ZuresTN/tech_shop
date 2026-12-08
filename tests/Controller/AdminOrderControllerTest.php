<?php

namespace App\Tests\Controller;

use App\Entity\Address;
use App\Entity\Category;
use App\Entity\CustomerOrder;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Enum\OrderStatus;
use App\Tests\AppWebTestCase;

class AdminOrderControllerTest extends AppWebTestCase
{
    private const INITIAL_STOCK = 8;
    private const ORDERED_QUANTITY = 2;

    public function testAdminSeesOrdersAndCanFilterByStatus(): void
    {
        $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $this->createOrder('CMD-TEST-002', OrderStatus::Delivered);
        $this->loginAsAdmin();

        $this->client->request('GET', '/admin/commandes');
        self::assertSelectorCount(2, 'tbody tr');

        $this->client->request('GET', '/admin/commandes?statut=delivered');
        self::assertSelectorCount(1, 'tbody tr');
        self::assertSelectorTextContains('tbody', 'CMD-TEST-002');
    }

    public function testAdminCanConfirmAPendingOrder(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $this->loginAsAdmin();

        $this->client->request('GET', '/admin/commandes/'.$order->getId());
        self::assertSelectorTextContains('tbody', 'Clavier de test');
        $this->client->submitForm('Marquer « Confirmée »');
        self::assertResponseRedirects('/admin/commandes/'.$order->getId());

        self::assertSame(OrderStatus::Confirmed, $this->reloadOrder($order)->getStatus());
        self::assertSame(self::INITIAL_STOCK, $this->currentStock($order));
    }

    public function testCancellingAnOrderRestoresStockOnlyOnce(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/commandes/'.$order->getId());
        $token = $crawler->filter('input[name="_token"]')->attr('value');
        $url = '/admin/commandes/'.$order->getId().'/statut';

        $this->client->request('POST', $url, ['_token' => $token, 'status' => 'cancelled']);
        $this->client->request('POST', $url, ['_token' => $token, 'status' => 'cancelled']);

        self::assertSame(OrderStatus::Cancelled, $this->reloadOrder($order)->getStatus());
        self::assertSame(self::INITIAL_STOCK + self::ORDERED_QUANTITY, $this->currentStock($order));
    }

    public function testCancellationRestoresAllQuantitiesForRepeatedProducts(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $product = $order->getItems()->first()->getProduct();
        $order->addItem((new OrderItem())->setProduct($product)->setQuantity(3));
        $this->entityManager->flush();
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/commandes/'.$order->getId());
        $token = $crawler->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/admin/commandes/'.$order->getId().'/statut', [
            '_token' => $token,
            'status' => 'cancelled',
        ]);

        self::assertSame(self::INITIAL_STOCK + self::ORDERED_QUANTITY + 3, $this->currentStock($order));
    }

    public function testForbiddenTransitionIsRejected(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Confirmed);
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/commandes/'.$order->getId());
        $token = $crawler->filter('input[name="_token"]')->attr('value');

        $this->client->request('POST', '/admin/commandes/'.$order->getId().'/statut', [
            '_token' => $token,
            'status' => 'delivered',
        ]);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-danger', 'ne peut pas passer');
        self::assertSame(OrderStatus::Confirmed, $this->reloadOrder($order)->getStatus());
    }

    public function testStatusChangeRequiresValidCsrfToken(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $this->loginAsAdmin();

        $this->client->request('POST', '/admin/commandes/'.$order->getId().'/statut', [
            '_token' => 'jeton-invalide',
            'status' => 'confirmed',
        ]);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(OrderStatus::Pending, $this->reloadOrder($order)->getStatus());
    }

    public function testOrdersAreForbiddenForClients(): void
    {
        $order = $this->createOrder('CMD-TEST-001', OrderStatus::Pending);
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/admin/commandes');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/admin/commandes/'.$order->getId());
        self::assertResponseStatusCodeSame(403);
    }

    private function createOrder(string $reference, OrderStatus $status): CustomerOrder
    {
        $customer = $this->createUser();
        $address = (new Address())
            ->setUser($customer)
            ->setRecipientName('Test Client')
            ->setStreet('1 rue de test')
            ->setCity('Tunis')
            ->setPostalCode('1000')
            ->setPhone('71000000');

        $category = (new Category())->setName('Catégorie '.$reference);
        // Stock après la commande : la quantité commandée a déjà été retirée.
        $product = (new Product())
            ->setName('Clavier de test')
            ->setDescription('Produit de test')
            ->setPrice('50.000')
            ->setStock(self::INITIAL_STOCK)
            ->setCategory($category);

        $order = (new CustomerOrder())
            ->setReference($reference)
            ->setUser($customer)
            ->setStatus($status)
            ->setShippingAddress($address)
            ->setSubtotal('100.000')
            ->setTotal('100.000')
            ->addItem((new OrderItem())->setProduct($product)->setQuantity(self::ORDERED_QUANTITY));

        foreach ([$address, $category, $product, $order] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        return $order;
    }

    private function reloadOrder(CustomerOrder $order): CustomerOrder
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(CustomerOrder::class)->find($order->getId());
    }

    private function currentStock(CustomerOrder $order): int
    {
        return $this->reloadOrder($order)->getItems()->first()->getProduct()->getStock();
    }
}
