<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Produit;
use App\Entity\Commande; 
use App\Entity\LigneCommande; 
use App\Service\PanierManager; 
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur qui gère toutes les opérations du panier d'achat.
 * L'accès est vérifié manuellement dans chaque méthode pour autoriser
 * uniquement ROLE_ACCUEIL et ROLE_ADMIN, empêchant ainsi le rôle PREPARATION
 * de créer une commande.
 */
#[Route('/panier', name: 'panier_')]
class PanierController extends AbstractController
{
    /**
     * Injection des services essentiels par le constructeur.
     *
     * @param PanierManager $panierManager Service pour gérer la session du panier.
     * @param EntityManagerInterface $em Gestionnaire d'entités de Doctrine pour la BDD.
     */
    public function __construct(
        private PanierManager $panierManager,
        private EntityManagerInterface $em
    ) {
    }

    /**
     * Méthode privée pour obtenir les données complètes du panier.
     *
     * @return array Un tableau contenant 'items' (la liste des articles formatés) et 'total'.
     */
    private function getPanierData(): array
    {
        // Récupère le panier brut de la session (ex: [ ['type'=>'produit', 'id'=>1], ['type'=>'menu', 'id'=>2, 'produits'=>[5,8,12]] ])
        $panierSession = $this->panierManager->getPanier();
        // Récupère les "Repository" (outils de recherche) pour les entités Produit et Menu
        $produitRepo = $this->em->getRepository(Produit::class);
        $menuRepo = $this->em->getRepository(Menu::class);
        // Prépare les deux variables que nous allons retourner à la fin
        $dataPanier = [];// Le tableau qui contiendra nos articles formatés
        $total = 0.0;// Le montant total de la commande
        
        // --- 2. BOUCLE PRINCIPALE ---
        // On parcourt chaque article ($item) trouvé dans le panier en session.
        // $key est l'identifiant unique de la ligne dans le panier (ex: "produit_1" ou "menu_abc123")
        foreach ($panierSession as $key => $item) {
            // On prépare le tableau qui va contenir les infos formatées de CET article            
            $entity = null;// Variable temporaire pour stocker l'objet (Produit ou Menu)
            $itemData = [
                'key' => $key,// L'id unique de la ligne (pour la suppression)
                'type' => $item['type'],// 'produit' ou 'menu'
                'quantity' => $item['quantity'],// La quantité (sera 1 pour un menu)
            ];
            // --- 3. LOGIQUE "PRODUIT"
            // On vérifie si l'article est un simple produit
            if ($item['type'] === 'produit') {
                $entity = $produitRepo->find($item['id']);
                if ($entity) {
                    // On récupère le prix et on le convertit en 'float'
                    $price = (float) $entity->getPrix();
                    // On remplit notre tableau $itemData avec les informations complètes
                    $itemData['entity'] = $entity;
                    $itemData['price'] = $price;
                    // Le sous-total (prix * quantité)
                    $itemData['subtotal'] = $price * $item['quantity'];
                    // On ajoute ce sous-total au grand total de la commande
                    $total += $itemData['subtotal'];
                    // On ajoute cet article formaté à notre tableau final
                    $dataPanier[] = $itemData;
                }

            // --- 4. LOGIQUE "MENU"
            // Sinon, on vérifie si l'article est un menu
            } elseif ($item['type'] === 'menu') {
                // On va chercher l'objet Menu complet en base de données
                $entity = $menuRepo->find($item['id']);
                if ($entity) {
                    // On récupère le prix de base du menu
                    $menuPrice = (float) $entity->getPrixBase();
                    // On prépare les variables pour calculer les surcoûts
                    $produitsDetails = [];// Tableau pour stocker les objets Produit du menu (Burger, Frites, Coca)
                    $surcoutTotal = 0.0;// Le total de tous les surcoûts (ex: +1.00€ pour le Bacon)
                    // On vérifie si le panier en session contient bien les produits choisis pour ce menu
                    if (isset($item['produits']) && is_array($item['produits'])) {
                        // On boucle sur chaque ID de produit choisi dans le menu
                        foreach ($item['produits'] as $produitId) {
                            $produit = $produitRepo->find($produitId);
                            if ($produit) {
                                // On stocke l'objet Produit (pour l'afficher dans le panier)
                                $produitsDetails[] = $produit;
                                // On ajoute le surcoût de ce produit au total des surcoûts
                                $surcoutTotal += (float) $produit->getSurcoutMenu();
                            }
                        }
                    }
                    // On remplit notre tableau $itemData avec les informations complètes
                    $itemData['entity'] = $entity;// L'objet Menu complet
                    $itemData['produitsDetails'] = $produitsDetails; // Les objets Produit contenus (pour l'affichage)
                    $itemData['price'] = $menuPrice + $surcoutTotal; // Le PRIX UNITAIRE RÉEL
                    $itemData['subtotal'] = $itemData['price'] * $item['quantity'];// Le sous-total
                    // On ajoute ce sous-total au grand total
                    $total += $itemData['subtotal'];
                    // On ajoute ce menu formaté à notre tableau final
                    $dataPanier[] = $itemData;
                }
            }
            // --- 5. NETTOYAGE
            // Si $entity est toujours null (le produit/menu n'a pas été trouvé en BDD)
            if (!$entity) {
                // On le supprime du panier en session pour éviter des erreurs futures
                $this->panierManager->remove($key);
            }
        }
        // --- 6. RETOUR ---
        // On retourne le tableau final formaté et le grand total
        return ['items' => $dataPanier, 'total' => $total];
    }
    
    /**
     * Affiche la page principale du panier.
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @return Response
     */
    #[Route('/', name: 'index')]
    public function index(): Response
    {
        // VÉRIFICATION MANUELLE
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            throw $this->createAccessDeniedException("Accès refusé. Seul le personnel d'accueil ou l'administration peut voir le panier.");
        }

        $panierData = $this->getPanierData();
        
        return $this->render('panier/index.html.twig', $panierData);
    }

    /**
     * Ajoute un PRODUIT simple au panier.
     * Cette fonction est appelée lorsque l'utilisateur clique sur "Ajouter"
     * sur une carte de produit dans la boutique.
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @param int $id L'ID du produit à ajouter (passé dans l'URL).
     * @return Response Une redirection vers la page du panier.
     */
    #[Route('/add/produit/{id}', name: 'add_produit')]
    public function addProduit(int $id): Response
    {
        // On commence par vérifier la sécurité :
        // Seuls 'ACCUEIL' ou 'ADMIN' ont le droit d'ajouter un produit.
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            // Si le rôle n'est pas bon, on bloque l'action avec une erreur 403.
            throw $this->createAccessDeniedException("Accès refusé. Seul le personnel d'accueil ou l'administration peut ajouter au panier.");
        }

        // On utilise l'EntityManager ($this->em) pour trouver le Repository de l'entité Produit
        // et on utilise la méthode find() pour chercher le produit avec l'ID reçu en paramètre.
        $produit = $this->em->getRepository(Produit::class)->find($id);

        // On vérifie si le produit a bien été trouvé en base de données.
        if ($produit) {
            // Si le produit existe, on utilise notre service PanierManager
            // pour l'ajouter à la session de l'utilisateur.
            $this->panierManager->add('produit', $id, 1);
            
            // On crée un message flash de succès pour informer l'utilisateur.
            $this->addFlash('success', 'Produit "' . $produit->getNom() . '" ajouté au panier.');
        
        } else {
            // Si le produit n'existe pas (mauvais ID dans l'URL), on crée un message d'erreur.
            $this->addFlash('error', 'Produit non trouvé.');
        }

        // Quoi qu'il arrive (succès ou erreur), on redirige l'utilisateur
        // vers la page principale du panier ('panier_index') pour qu'il voit le résultat.
        return $this->redirectToRoute('panier_index');
    }

    /**
     * Redirige vers la page de composition de menu (MenuComposerController).
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @param int $id L'ID du menu à composer.
     * @return Response
     */
    #[Route('/add/menu/{id}', name: 'add_menu')]
    public function addMenu(int $id): Response
    {
        // VÉRIFICATION MANUELLE
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            throw $this->createAccessDeniedException("Accès refusé. Seul le personnel d'accueil ou l'administration peut composer un menu.");
        }

        return $this->redirectToRoute('menu_composer_index', ['id' => $id]);
    }


    /**
     * Supprime un article spécifique du panier (produit ou menu).
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @param string $key La clé unique de l'article dans le panier.
     * @return Response
     */
    #[Route('/remove/{key}', name: 'remove')]
    public function remove(string $key): Response
    {
        // VÉRIFICATION MANUELLE
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            throw $this->createAccessDeniedException("Accès refusé.");
        }

        $this->panierManager->remove($key);
        $this->addFlash('success', 'Article retiré du panier.');
        
        return $this->redirectToRoute('panier_index');
    }

    /**
     * Vide entièrement le panier.
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @return Response
     */
    #[Route('/clear', name: 'clear')]
    public function clear(): Response
    {
        // VÉRIFICATION MANUELLE
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            throw $this->createAccessDeniedException("Accès refusé.");
        }

        $this->panierManager->clear();
        $this->addFlash('success', 'Votre panier a été vidé.');

        return $this->redirectToRoute('panier_index');
    }

    /**
     * Fonction la plus importante : Valide le panier.
     * Transforme le panier en session en entités Commande et LigneCommande persistées en BDD.
     * Gère la logique complexe des "menus groupés" (lignes mères/enfants).
     * Accès réservé aux rôles ACCUEIL et ADMIN.
     *
     * @return Response
     */
    #[Route('/validate', name: 'validate')]
    public function validate(): Response
    {
        // ---1 SÉCURITÉ ---
        // On vérifie manuellement que l'utilisateur a le droit de valider une commande.
        // Seuls 'ACCUEIL' ou 'ADMIN' le peuvent. 'PREPARATION' est bloqué.
        $hasAccess = $this->isGranted('ROLE_ACCUEIL') || $this->isGranted('ROLE_ADMIN');
        if (!$hasAccess) {
            throw $this->createAccessDeniedException("Accès refusé. Seul le personnel d'accueil ou l'administration peut valider une commande.");
        }

        // --- 2 INITIALISATION ---
        // On récupère l'utilisateur actuellement connecté (on sait qu'il a le bon rôle).
        /** @var \App\Entity\Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        // On appelle notre fonction privée pour "traduire" le panier session
        // en un tableau d'objets formatés, avec les prix et totaux calculés.
        $panierData = $this->getPanierData();
        $panierItems = $panierData['items'];

        // ---3 : VÉRIFICATION (PANIER VIDE) ---
        // On vérifie si le panier est vide avant de continuer.
        if (empty($panierItems)) {
            // Si oui, on affiche un message d'erreur et on redirige vers le panier.
            $this->addFlash('error', 'Impossible de valider : votre panier est vide.');
            return $this->redirectToRoute('panier_index');
        }

        // ---4 CRÉATION DE LA COMMANDE (L'ENTÊTE) ---
        // Le panier n'est pas vide, on peut créer l'objet Commande principal.
        $commande = new Commande();
        $commande->setDateCreation(new \DateTimeImmutable()); // On horodate la commande
        $commande->setStatut('En attente'); // Statut initial pour la préparation
        $commande->setUtilisateur($utilisateur); // On lie la commande à l'utilisateur
        
        // ---5 : BOUCLE DE CRÉATION DES LIGNES (LE CŒUR DE LA LOGIQUE) ---
        // On parcourt chaque article formaté de notre $panierData.
        foreach ($panierItems as $item) {
            
            // CAS A : L'article est un produit simple
            if ($item['type'] === 'produit') {
                // On crée une nouvelle LigneCommande
                $ligneCommande = new LigneCommande();
                $ligneCommande->setProduit($item['entity']);   // On lie le produit
                $ligneCommande->setQuantite($item['quantity']); // On met la quantité
                $ligneCommande->setPrixUnitaire(number_format($item['price'], 2, '.', '')); // On fixe son prix
                
                // On attache cette ligne à la commande principale
                $commande->addLigneCommande($ligneCommande); 
                // On dit à Doctrine de la sauvegarder
                $this->em->persist($ligneCommande);

            // CAS B : L'article est un menu (logique complexe)
            } elseif ($item['type'] === 'menu') {
                
                // C'est la clé de notre logique : on génère un ID de groupe unique.
                // Cet ID va lier la ligne "mère" (le menu) et ses lignes "enfants" (les produits choisis).
                $groupeMenuId = random_int(100000, 999999);

                // B.1) On crée la ligne "MÈRE" (le menu)
                $ligneMenu = new LigneCommande();
                $ligneMenu->setMenu($item['entity']);       // On lie le menu
                $ligneMenu->setQuantite($item['quantity']); // Quantité (toujours 1 pour un menu)
                
                // Le prix de la ligne mère est le PRIX DE BASE du menu (ex: 9.90€)
                $prixBaseMenu = (float) $item['entity']->getPrixBase();
                $ligneMenu->setPrixUnitaire(number_format($prixBaseMenu, 2, '.', ''));
                $ligneMenu->setGroupeMenu($groupeMenuId);   // On l'attache au groupe

                $commande->addLigneCommande($ligneMenu);
                $this->em->persist($ligneMenu);

                // B.2) On crée les lignes "ENFANTS" (les produits du menu)
                if (isset($item['produitsDetails']) && is_array($item['produitsDetails'])) {
                    // On boucle sur les produits qui ont été choisis (Burger, Frites, Coca...)
                    foreach ($item['produitsDetails'] as $produitDuMenu) {
                        $ligneProduitMenu = new LigneCommande();
                        $ligneProduitMenu->setProduit($produitDuMenu); // On lie le produit (ex: Coca)
                        $ligneProduitMenu->setQuantite($item['quantity']); // Toujours 1
                        
                        // Le prix de la ligne enfant est UNIQUEMENT le SURCOÛT
                        // (ex: 0.00€ pour le Coca, +1.00€ pour le Burger Bacon)
                        $surcoutProduit = (float) $produitDuMenu->getSurcoutMenu();
                        $ligneProduitMenu->setPrixUnitaire(number_format($surcoutProduit, 2, '.', ''));
                        $ligneProduitMenu->setGroupeMenu($groupeMenuId); // On l'attache AU MÊME GROUPE

                        $commande->addLigneCommande($ligneProduitMenu);
                        $this->em->persist($ligneProduitMenu);
                    }
                }
            }
        } // Fin de la boucle

        // ---6 : FINALISATION ET SAUVEGARDE ---
        
        // On dit à Doctrine de sauvegarder aussi la commande principale
        // (Son montant total sera calculé automatiquement par la fonction 'recalculerMontantTotal'
        // que nous avons mise dans l'entité Commande)
        $this->em->persist($commande);
        
        // Doctrine exécute toutes les requêtes (INSERT INTO ...) en une seule transaction
        $this->em->flush(); 

        // 7 : NETTOYAGE ET RETOUR UTILISATEUR ---
        
        // La commande est en BDD, on vide le panier de la session
        $this->panierManager->clear();

        // On prépare un message de succès pour l'utilisateur
        $this->addFlash('success', sprintf('Commande n°%s validée avec succès ! Votre commande est en attente de préparation.', $commande->getId()));
        
        // On redirige vers la boutique (évite le re-post du formulaire si l'utilisateur fait F5)
        return $this->redirectToRoute('app_boutique'); 
    }

} 