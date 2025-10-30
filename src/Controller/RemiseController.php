<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/remise')]
#[IsGranted('ROLE_ACCUEIL')] // Sécurisé pour le personnel d'accueil
final class RemiseController extends AbstractController
{
    /**
     * Affiche les commandes prêtes à être remises.
     */
    #[Route('/', name: 'app_remise_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        // On récupère les commandes "Prête", triées par la plus ancienne
        $commandesPretes = $commandeRepository->findBy(
            ['statut' => 'Prête'],
            ['dateCreation' => 'ASC']
        );

        // On prépare les données pour l'affichage (logique identique à PreparationController)
        $commandesData = [];
        foreach ($commandesPretes as $commande) {
            $lignesFormattees = [];
            $groupesMenu = [];

            // 1. Grouper toutes les lignes par 'groupeMenu'
            foreach ($commande->getLigneCommandes() as $ligne) {
                $groupeId = $ligne->getGroupeMenu();
                
                if ($groupeId === null) {
                    $lignesFormattees[] = [ 'type' => 'produit', 'ligne' => $ligne ];
                } else {
                    $groupesMenu[$groupeId][] = $ligne;
                }
            }

            // 2. Reconstituer les menus à partir des groupes
            foreach ($groupesMenu as $groupeId => $lignesDuGroupe) {
                $ligneMenu = null;
                $produitsDuMenu = [];
                
                foreach ($lignesDuGroupe as $ligne) {
                    if ($ligne->getMenu() !== null) {
                        $ligneMenu = $ligne;
                    } else {
                        $produitsDuMenu[] = $ligne->getProduit();
                    }
                }
                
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

        return $this->render('remise/index.html.twig', [
            'commandesData' => $commandesData,
        ]);
    }

    /**
     * Nouvelle action pour changer le statut d'une commande à "Terminée"
     */
    #[Route('/set-terminee/{id}', name: 'app_remise_set_terminee', methods: ['POST'])]
    public function setTerminee(Commande $commande, EntityManagerInterface $em): Response
    {
        // Vérifie si la commande est bien "Prête" avant de la changer
        if ($commande->getStatut() === 'Prête') {
            $commande->setStatut('Terminée');
            $em->flush();
            $this->addFlash('success', 'La commande n°' . $commande->getId() . ' a été remise au client.');
        } else {
            $this->addFlash('warning', 'La commande n°' . $commande->getId() . ' n\'était pas "Prête".');
        }

        return $this->redirectToRoute('app_remise_index');
    }
}
