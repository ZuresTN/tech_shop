<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
}
