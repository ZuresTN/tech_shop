<?php

namespace App\Controller\Admin;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/commandes')]
class OrderController extends AbstractController
{
    #[Route('', name: 'admin_order_index', methods: ['GET'])]
    public function index(Request $request, CustomerOrderRepository $orderRepository): Response
    {
        $status = OrderStatus::tryFrom($request->query->getString('statut'));

        return $this->render('admin/order/index.html.twig', [
            'orders' => $orderRepository->findForAdmin($status),
            'currentStatus' => $status,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    #[Route('/{id}', name: 'admin_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(CustomerOrder $order): Response
    {
        return $this->render('admin/order/show.html.twig', ['order' => $order]);
    }
}
