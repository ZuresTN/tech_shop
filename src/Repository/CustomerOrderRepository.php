<?php

namespace App\Repository;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CustomerOrder>
 */
class CustomerOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomerOrder::class);
    }

    /**
     * @return list<CustomerOrder>
     */
    public function findForAdmin(?OrderStatus $status = null): array
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->addSelect('u')
            ->join('o.user', 'u')
            ->orderBy('o.createdAt', 'DESC');

        if ($status) {
            $queryBuilder->andWhere('o.status = :status')->setParameter('status', $status);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
