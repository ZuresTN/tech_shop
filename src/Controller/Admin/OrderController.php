<?php

namespace App\Controller\Admin;

use App\Repository\CustomerOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/commandes')]
class OrderController extends AbstractController
{
    #[Route('', name: 'admin_order_index', methods: ['GET'])]
    public function index(CustomerOrderRepository $orderRepository): Response
    {
        return $this->render('admin/order/index.html.twig', [
            'orders' => $orderRepository->findForAdmin(),
        ]);
    }
}
