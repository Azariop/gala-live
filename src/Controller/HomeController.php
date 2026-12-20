<?php

namespace App\Controller;

use App\Repository\CagnotteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(CagnotteRepository $cagnotteRepo): Response
    {
        $cagnotteActive = $cagnotteRepo->findOneBy(['estActive' => true]);

        return $this->render('home/index.html.twig', [
            'cagnotte' => $cagnotteActive,
        ]);
    }
}