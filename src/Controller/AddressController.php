<?php

namespace App\Controller;

use App\Entity\Address;
use App\Form\AddressType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/compte/adresses')]
#[IsGranted('ROLE_USER')]
class AddressController extends AbstractController
{
    #[Route('', name: 'app_address_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('address/index.html.twig', ['addresses' => $this->getUser()->getAddresses()]);
    }

    #[Route('/ajouter', name: 'app_address_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $address = (new Address())->setUser($this->getUser());
        $form = $this->createForm(AddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($address);
            $entityManager->flush();
            $this->addFlash('success', 'Adresse ajoutée.');

            return $this->redirectToRoute('app_address_index');
        }

        return $this->render('address/form.html.twig', ['form' => $form, 'title' => 'Ajouter une adresse']);
    }

    #[Route('/{id}/modifier', name: 'app_address_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Address $address, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessOwner($address);
        $form = $this->createForm(AddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Adresse modifiée.');

            return $this->redirectToRoute('app_address_index');
        }

        return $this->render('address/form.html.twig', ['form' => $form, 'title' => 'Modifier l\'adresse']);
    }

    #[Route('/{id}/supprimer', name: 'app_address_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Address $address, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessOwner($address);

        if (!$this->isCsrfTokenValid('delete-address-'.$address->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $entityManager->remove($address);
        $entityManager->flush();
        $this->addFlash('success', 'Adresse supprimée.');

        return $this->redirectToRoute('app_address_index');
    }

    // 404 plutôt que 403 : on ne révèle pas qu'une adresse existe chez un autre client.
    private function denyUnlessOwner(Address $address): void
    {
        if ($address->getUser() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }
    }
}
