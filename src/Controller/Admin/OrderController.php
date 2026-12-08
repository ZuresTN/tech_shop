<?php

namespace App\Controller\Admin;

use App\Entity\CustomerOrder;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use App\Service\OrderStatusManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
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

    #[Route('/{id}/statut', name: 'admin_order_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatus(CustomerOrder $order, Request $request, OrderStatusManager $statusManager): Response
    {
        if (!$this->isCsrfTokenValid('order-status-'.$order->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $newStatus = OrderStatus::tryFrom($request->getPayload()->getString('status'));
        if (!$newStatus) {
            throw $this->createNotFoundException('Statut inconnu.');
        }

        try {
            $statusManager->changeStatus($order, $newStatus);
            $this->addFlash('success', sprintf('La commande est maintenant « %s ».', $newStatus->label()));
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
    }
}
