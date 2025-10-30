<?php

namespace App\Controller;

use App\Entity\Commande; 
use App\Repository\CommandeRepository; 
use Doctrine\ORM\EntityManagerInterface; 
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/preparation')] 
#[IsGranted('ROLE_PREPARATION')] // Sécurise tout le contrôleur)
final class PreparationController extends AbstractController
{
    #[Route('/', name: 'app_preparation', methods: ['GET'])] 
    public function index(CommandeRepository $commandeRepository): Response 
    {
        // On récupère les commandes "En attente", triées par la plus ancienne
        $commandesEnAttente = $commandeRepository->findBy(
            ['statut' => 'En attente'],
            ['dateCreation' => 'ASC']
        );

        // On prépare les données pour l'affichage
        $commandesData = [];
        foreach ($commandesEnAttente as $commande) {
            $lignesFormattees = [];
            $groupesMenu = [];

            // 1. Grouper toutes les lignes par 'groupeMenu'
            foreach ($commande->getLigneCommandes() as $ligne) {
                $groupeId = $ligne->getGroupeMenu();
                
                if ($groupeId === null) {
                    // C'est un produit simple, on l'ajoute directement
                    $lignesFormattees[] = [
                        'type' => 'produit',
                        'ligne' => $ligne
                    ];
                } else {
                    // C'est une ligne de menu (mère ou enfant)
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
                        $produitsDuMenu[] = $ligne->getProduit(); // C'est un produit "enfant"
                    }
                }
                
                if ($ligneMenu) {
                    $lignesFormattees[] = [
                        'type' => 'menu',
                        'ligneMenu' => $ligneMenu, // LigneCommande de la mère
                        'produits' => $produitsDuMenu // Array d'entités Produit
                    ];
                }
            }

            $commandesData[] = [
                'commande' => $commande,
                'lignes' => $lignesFormattees
            ];
        }

        return $this->render('preparation/index.html.twig', [
            'commandesData' => $commandesData, // On envoie les données préparées
        ]);
    }

    /**
     * action pour changer le statut d'une commande à "Prête"
     */
    #[Route('/set-prete/{id}', name: 'app_preparation_set_prete', methods: ['POST'])]
    public function setPrete(Commande $commande, EntityManagerInterface $em): Response
    {
        // Vérifie si la commande est bien "En attente" avant de la changer
        if ($commande->getStatut() === 'En attente') {
            $commande->setStatut('Prête');
            $em->flush();
            $this->addFlash('success', 'La commande n°' . $commande->getId() . ' est marquée comme PRÊTE.');
        } else {
            $this->addFlash('warning', 'La commande n°' . $commande->getId() . ' n\'était pas "En attente".');
        }

        return $this->redirectToRoute('app_preparation');
    }
}
