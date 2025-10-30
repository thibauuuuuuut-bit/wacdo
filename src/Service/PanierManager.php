<?php

namespace App\Service;

use App\Entity\Menu;
use App\Entity\Produit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Service pour gérer l'ajout, la suppression et le calcul du panier en session.
 */
class PanierManager
{
    private const PANIER_KEY = 'panier_data';
    private SessionInterface $session;
    private EntityManagerInterface $em;

    public function __construct(RequestStack $requestStack, EntityManagerInterface $em)
        // L'injection de RequestStack est nécessaire pour accéder à la SessionInterface en Symfony
    {
        $this->session = $requestStack->getSession();
        $this->em = $em;
    }

    /**
     * Récupère le contenu actuel du panier stocké en session.
     * Le panier est un tableau associatif: 
     * ['p_<id>' => ['type' => 'produit', 'id' => <id>, 'quantity' => <qty>]]
     * ['mc_<uniqid>' => ['type' => 'menu', 'id' => <id>, 'quantity' => 1, 'produits' => [pid1, pid2, ...]]]
     * @return array
     */
    public function getPanier(): array
    {
        return $this->session->get(self::PANIER_KEY, []);
    }

    /**
     * Sauvegarde le panier dans la session.
     */
    private function savePanier(array $panier): void
    {
        $this->session->set(self::PANIER_KEY, $panier);
    }

    /**
     * Ajoute un produit ou un menu au panier.
     * @param string $type 'produit' ou 'menu'
     * @param int $id ID de l'entité
     * @param int $quantity Quantité à ajouter
     */
    public function add(string $type, int $id, int $quantity = 1): void
    {
            // CETTE MÉTHODE GÈRE SEULEMENT LES PRODUITS
        if ($type !== 'produit') {
            // Idéalement, lever une exception ou logger une erreur
            return; 
        }

        $panier = $this->getPanier();
        $key = 'p_' . $id; // Ex: 'p_15'
        // --- FIN MODIFICATION ---

        if ($quantity <= 0) {
            $this->remove($key);
            return;
        }

        if (isset($panier[$key])) {
            // L'article existe, on augmente la quantité
            $panier[$key]['quantity'] += $quantity;
        } else {
            // Nouvel article
            $panier[$key] = [
                'type' => 'produit', // Modifié (on force 'produit')
                'id' => $id,
                'quantity' => $quantity,
            ];
        }

        $this->savePanier($panier);
    }

    
    /**
     *  Ajoute un menu configuré au panier.
     */
    public function addMenuConfig(int $menuId, array $productIds): void
    {
        $panier = $this->getPanier();
        
        // On génère une clé unique pour ce menu configuré, 
        // pour permettre d'ajouter plusieurs fois le même menu (ex: 2 Menus Classic)
        $key = 'mc_' . uniqid(); 

        $panier[$key] = [
            'type' => 'menu',
            'id' => $menuId,
            'quantity' => 1, // On ajoute 1 menu configuré à la fois
            'produits' => $productIds // On stocke les IDs des produits choisis
        ];

        $this->savePanier($panier);
    }
    


    /**
     * Définit la quantité d'un article spécifique.
     * @param string $key Clé de l'article dans le panier (ex: 'p_15')
     * @param int $quantity Nouvelle quantité
     */
    public function setQuantity(string $key, int $quantity): void
    {
        $panier = $this->getPanier();

        if (!isset($panier[$key])) {
            return;
        }

       
        // On ne peut pas changer la quantité d'un menu configuré (il faut le supprimer/ré-ajouter)
        if (str_starts_with($key, 'mc_')) {
             if ($quantity <= 0) {
                 $this->remove($key);
             }
             return; // On ne peut pas mettre la quantité à 2, 3...
        }
        

        if ($quantity <= 0) {
            $this->remove($key);
            return;
        }

        $panier[$key]['quantity'] = $quantity;
        $this->savePanier($panier);
    }

    /**
     * Supprime un article du panier.
     * @param string $key Clé de l'article dans le panier (ex: 'p_15' ou 'mc_...')
     */
    public function remove(string $key): void
    {
        $panier = $this->getPanier();

        if (isset($panier[$key])) {
            unset($panier[$key]);
        }

        $this->savePanier($panier);
    }

    /**
     * Vide complètement le panier.
     */
    public function clear(): void
    {
        $this->session->remove(self::PANIER_KEY);
    }

    /**
     * Calcule le montant total du panier en allant chercher les prix
     * en base de données pour garantir l'exactitude.
     * @return float
     */
    public function getTotal(): float
    {
        $total = 0.0;
        $panier = $this->getPanier();
        $produitRepo = $this->em->getRepository(Produit::class);
        $menuRepo = $this->em->getRepository(Menu::class);

        foreach ($panier as $key => $item) { // $key est maintenant important
            $id = $item['id'];
            $quantity = $item['quantity'];
            $entity = null;
            $price = 0.0;

            if ($item['type'] === 'produit') {
                $entity = $produitRepo->find($id);
                $price = $entity ? (float)$entity->getPrix() : 0.0;
                $total += $price * $quantity; // Total pour les produits

            } elseif ($item['type'] === 'menu') {
                // ANCIENNE LOGIQUE (modifiée) : On va chercher le prix de base du menu
                // et on ignore les surcoûts des produits pour l'instant (géré en phase 2)
                $entity = $menuRepo->find($id);
                $price = $entity ? (float)$entity->getPrixBase() : 0.0;
                
                
                $total += $price * $quantity; // quantity est 1
            }
        }

        return round($total, 2);
    }
}