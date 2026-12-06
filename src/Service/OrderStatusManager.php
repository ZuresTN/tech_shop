<?php

namespace App\Service;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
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
            if (!$order->getStatus()->canTransitionTo($newStatus)) {
                throw new \DomainException(sprintf(
                    'Une commande « %s » ne peut pas passer au statut « %s ».',
                    $order->getStatus()->label(),
                    $newStatus->label(),
                ));
            }

            if (OrderStatus::Cancelled === $newStatus) {
                foreach ($order->getItems() as $item) {
                    $product = $item->getProduct();
                    $product->setStock($product->getStock() + $item->getQuantity());
                }
            }

            $order->setStatus($newStatus);
        });
    }
}
