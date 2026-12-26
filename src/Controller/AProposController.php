<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AProposController extends AbstractController
{
    #[Route('/echafi-zakariya', name: 'app_echafi_zakariya')]
    public function index(): Response
    {
        return $this->render('a_propos/index.html.twig');
    }
}