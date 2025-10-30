<?php

namespace App\Controller;

use App\Repository\MenuRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
// --- MODIFICATION 1 ---
// On supprime l'import 'IsGranted' car on n'en a plus besoin
// use Symfony\Component\Security\Http\Attribute\IsGranted; 

/**
 * Ce contrôleur gère l'interface de Borne de Commande.
 * L'accès est contrôlé manuellement dans les méthodes.
 */
#[Route('/boutique')] 

class BoutiqueController extends AbstractController
{
    /**
     * Affiche la liste des produits et menus disponibles pour la commande.
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     */
    #[Route('', name: 'app_boutique')] 
    public function index(ProduitRepository $produitRepository, MenuRepository $menuRepository): Response
    {
        // --- VÉRIFICATION MANUELLE ---
        // On vérifie que seul le personnel d'Accueil ou un Admin peut accéder
        // à l'interface de prise de commande.
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            // Si l'utilisateur n'a pas le bon rôle (ex: PREPARATION), on le bloque.
            throw $this->createAccessDeniedException("Accès refusé. Seul le personnel d'accueil ou l'administration peut créer une commande.");
        }
       

        // Récupère tous les produits disponibles
        $produits = $produitRepository->findBy(['dispo' => true]);
        
        // Récupère tous les menus (la disponibilité sera gérée au niveau des produits)
        $menus = $menuRepository->findAll();

        
        return $this->render('boutique/index.html.twig', [
            'produits' => $produits,
            'menus' => $menus,
        ]);
    }
}