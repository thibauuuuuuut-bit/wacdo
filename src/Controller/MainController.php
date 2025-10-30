<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route; 
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MainController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    #[IsGranted('ROLE_USER')] // Assure qu'un utilisateur est connecté
    public function index(): Response
    {
        $user = $this->getUser();
        
        // 1. ROLE_ADMIN (prioritaire)
        if ($this->isGranted('ROLE_ADMIN')) {
            // Redirige vers l'historique 
            return $this->redirectToRoute('app_historique_index');
        }
        
        // 2. ROLE_ACCUEIL
        if ($this->isGranted('ROLE_ACCUEIL')) {
            return $this->redirectToRoute('app_boutique');
        }

        // 3. ROLE_PREPARATION
        if ($this->isGranted('ROLE_PREPARATION')) {
            return $this->redirectToRoute('app_preparation');
        }

        // Si rôle insuffisant
        return $this->redirectToRoute('app_logout');
    }
}