<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Repository\ProduitRepository;
use App\Service\PanierManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted; // <-- AJOUTÉ

#[Route('/menu/composer')]
#[IsGranted('ROLE_USER')] // <-- AJOUTÉ : Exige une connexion
class MenuComposerController extends AbstractController
{
    /**
     * Affiche la page de composition d'un menu.
     */
    #[Route('/{id}', name: 'menu_composer_index', methods: ['GET'])]
    public function index(Menu $menu, ProduitRepository $produitRepository): Response
    {
        $choix = [];
        $regles = $menu->getRegleChoixs(); // Récupère les règles (ex: "1 Plat", "1 Boisson")

        foreach ($regles as $regle) {
            $categorie = $regle->getCategorie();
            if ($categorie) {
                // Trouve les produits disponibles pour cette catégorie
                $produits = $produitRepository->findBy(['categorie' => $categorie, 'dispo' => true]);
                
                $choix[] = [
                    'regle' => $regle,
                    'categorie' => $categorie,
                    'produits' => $produits,
                ];
            }
        }

        return $this->render('menu_composer/index.html.twig', [
            'menu' => $menu,
            'choix' => $choix,
        ]);
    }

    /**
     * Traite la soumission du formulaire de composition et l'ajoute au panier.
     */
    #[Route('/{id}/add', name: 'menu_composer_add', methods: ['POST'])]
    public function add(Request $request, Menu $menu, PanierManager $panierManager): Response
    {
        // Récupère les produits soumis depuis le formulaire
        // (ex: ['cat_id_1' => 'prod_id_5', 'cat_id_2' => 'prod_id_8'])
        $submittedProduits = $request->request->all('produits');
        
        $productIds = array_values($submittedProduits); // On a juste besoin des IDs des produits

        // Validation basique 
        if (empty($productIds)) {
            $this->addFlash('error', 'Vous devez sélectionner des produits pour composer votre menu.');
            return $this->redirectToRoute('menu_composer_index', ['id' => $menu->getId()]);
        }
        
        // On utilise la NOUVELLE méthode du PanierManager
        $panierManager->addMenuConfig($menu->getId(), $productIds);
        
        $this->addFlash('success', 'Menu "' . $menu->getNom() . '" ajouté au panier.');
        
        // Redirige vers le panier
        return $this->redirectToRoute('panier_index');
    }
}
