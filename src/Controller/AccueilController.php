<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->isGranted('ROLE_AGENT')) {
            return $this->redirectToRoute('app_dashboard');
        }
        if ($this->isGranted('ROLE_ETUDIANT')) {
            return $this->redirectToRoute('catalogue_index');
        }

        return $this->redirectToRoute('app_login');
    }
}