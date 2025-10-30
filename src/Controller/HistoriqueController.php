<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[Route('/historique')]
// La vérification se fera manuellement à l'intérieur de la méthode.
final class HistoriqueController extends AbstractController
{
    /**
     * Affiche la liste de TOUTES les commandes (historique).
     */
    #[Route('/', name: 'app_historique_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        
        // On vérifie manuellement si l'utilisateur a l'un des rôles requis.
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') ||
                       $this->isGranted('ROLE_PREPARATION') ||
                       $this->isGranted('ROLE_ADMIN');

        if (!$hasAccess) {
            // Si l'utilisateur n'a AUCUN de ces rôles, on génère l'erreur 403.
            throw $this->createAccessDeniedException("Accès refusé. Vous n'avez pas les droits nécessaires.");
        }

        $commandes = $commandeRepository->findBy(
            [], // Pas de filtre de statut
            ['dateCreation' => 'DESC'] // Tri par date décroissante
        );

        // On prépare les données pour l'affichage
        $commandesData = [];
        foreach ($commandes as $commande) {
            $lignesFormattees = [];
            $groupesMenu = [];

            // 1. Grouper toutes les lignes par 'groupeMenu'
            foreach ($commande->getLigneCommandes() as $ligne) {
                $groupeId = $ligne->getGroupeMenu();
                
                if ($groupeId === null) {
                    // C'est un produit simple
                    $lignesFormattees[] = [ 'type' => 'produit', 'ligne' => $ligne ];
                } else {
                    // C'est une ligne appartenant à un menu
                    $groupesMenu[$groupeId][] = $ligne;
                }
            }

            // 2. Reconstituer les menus à partir des groupes
            foreach ($groupesMenu as $groupeId => $lignesDuGroupe) {
                $ligneMenu = null;
                $produitsDuMenu = [];
                
                foreach ($lignesDuGroupe as $ligne) {
                    if ($ligne->getMenu() !== null) {
                        $ligneMenu = $ligne; // C'est la ligne "mère"
                    } else {
                        $produitsDuMenu[] = $ligne->getProduit(); // C'est une ligne "enfant"
                    }
                }
                
                // On ajoute le menu formaté
                if ($ligneMenu) {
                    $lignesFormattees[] = [
                        'type' => 'menu',
                        'ligneMenu' => $ligneMenu,
                        'produits' => $produitsDuMenu
                    ];
                }
            }

            $commandesData[] = [
                'commande' => $commande,
                'lignes' => $lignesFormattees
            ];
        }

        // Le chemin vers le template (dans templates/historique/index.html.twig)
        return $this->render('historique/index.html.twig', [
            'commandesData' => $commandesData,
        ]);
    }
}