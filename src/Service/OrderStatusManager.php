<?php

namespace App\Service;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderStatusManager
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @throws \DomainException si le changement de statut n'est pas autorisé
     */
    public function changeStatus(CustomerOrder $order, OrderStatus $newStatus): void
    {
        $this->entityManager->wrapInTransaction(function () use ($order, $newStatus): void {
            // Relecture avec verrou : deux annulations simultanées ne restituent le stock qu'une seule fois.
            $this->entityManager->refresh($order, LockMode::PESSIMISTIC_WRITE);

            if (!$order->getStatus()->canTransitionTo($newStatus)) {
                throw new \DomainException(sprintf(
                    'Une commande « %s » ne peut pas passer au statut « %s ».',
                    $order->getStatus()->label(),
                    $newStatus->label(),
                ));
            }

            if (OrderStatus::Cancelled === $newStatus) {
                $lockedProducts = [];
                foreach ($order->getItems() as $item) {
                    $product = $item->getProduct();
                    if (!isset($lockedProducts[$product->getId()])) {
                        $this->entityManager->refresh($product, LockMode::PESSIMISTIC_WRITE);
                        $lockedProducts[$product->getId()] = true;
                    }
                    $product->setStock($product->getStock() + $item->getQuantity());
                }
            }

            $order->setStatus($newStatus);
        });
    }
}
