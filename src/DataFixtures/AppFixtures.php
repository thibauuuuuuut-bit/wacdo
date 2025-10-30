<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Menu;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Entity\RegleChoix;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    // Injection du service de hachage de mot de passe
    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // --- 1. CRÉATION DES 3 UTILISATEURS ---

        // 1.1 Administrateur (tous les rôles)
        $admin = new Utilisateur();
        $admin->setEmail('admin@wacdo.fr');
        $admin->setNom('Istrateur');
        $admin->setPrenom('Amine');
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_ACCUEIL', 'ROLE_PREPARATION']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'password'));
        $manager->persist($admin);

        // 1.2 Préparation
        $prepa = new Utilisateur();
        $prepa->setEmail('prepa@wacdo.fr');
        $prepa->setNom('Hères');
        $prepa->setPrenom('Axel');
        $prepa->setRoles(['ROLE_PREPARATION']);
        $prepa->setPassword($this->passwordHasher->hashPassword($prepa, 'password'));
        $manager->persist($prepa);

        // 1.3 Accueil
        $accueil = new Utilisateur();
        $accueil->setEmail('accueil@wacdo.fr');
        $accueil->setNom('Cueil');
        $accueil->setPrenom('Anna');
        $accueil->setRoles(['ROLE_ACCUEIL']);
        $accueil->setPassword($this->passwordHasher->hashPassword($accueil, 'password'));
        $manager->persist($accueil);


        // --- 2. CRÉATION DES CATÉGORIES ---
        
        $catPlats = new Categorie();
        $catPlats->setNom('Plats');
        $manager->persist($catPlats);
        
        $catAccompagnements = new Categorie();
        $catAccompagnements->setNom('Accompagnements');
        $manager->persist($catAccompagnements);

        $catBoissons = new Categorie();
        $catBoissons->setNom('Boissons');
        $manager->persist($catBoissons);
        
        $catDesserts = new Categorie();
        $catDesserts->setNom('Desserts');
        $manager->persist($catDesserts);


        // --- 3. CRÉATION DES 6 BURGERS (PLATS) ---
        // (3 avec surcoût, 3 sans surcoût)

        $p_burger1 = new Produit();
        $p_burger1->setNom('Cheeseburger');
        $p_burger1->setDescription('Un classique avec fromage fondant.');
        $p_burger1->setPrix(6.50);
        $p_burger1->setPhoto('burger-cheese.jpg');
        $p_burger1->setCategorie($catPlats);
        $p_burger1->setDispo(true);
        $p_burger1->setSurcoutMenu(0.00); // Sans surcoût
        $manager->persist($p_burger1);

        $p_burger2 = new Produit();
        $p_burger2->setNom('Burger Bacon');
        $p_burger2->setDescription('Le Cheeseburger avec du bacon croustillant.');
        $p_burger2->setPrix(7.50);
        $p_burger2->setPhoto('burger-bacon.jpg');
        $p_burger2->setCategorie($catPlats);
        $p_burger2->setDispo(true);
        $p_burger2->setSurcoutMenu(1.00); // AVEC SURCOUT (1)
        $manager->persist($p_burger2);

        $p_burger3 = new Produit();
        $p_burger3->setNom('Royal Cheeseburger');
        $p_burger3->setDescription('Double fromage.');
        $p_burger3->setPrix(8.50);
        $p_burger3->setPhoto('burger-royal-cheese.jpg');
        $p_burger3->setCategorie($catPlats);
        $p_burger3->setDispo(true);
        $p_burger3->setSurcoutMenu(1.50); // AVEC SURCOUT (2)
        $manager->persist($p_burger3);
        
        $p_burger4 = new Produit();
        $p_burger4->setNom('Chicken Burger');
        $p_burger4->setDescription('Poulet croustillant et mayonnaise.');
        $p_burger4->setPrix(7.00);
        $p_burger4->setPhoto('burger-chicken.jpg');
        $p_burger4->setCategorie($catPlats);
        $p_burger4->setDispo(true);
        $p_burger4->setSurcoutMenu(0.00); // Sans surcoût
        $manager->persist($p_burger4);

        $p_burger5 = new Produit();
        $p_burger5->setNom('Veggie Burger');
        $p_burger5->setDescription('Galette de légumes et sauce tartare.');
        $p_burger5->setPrix(7.20);
        $p_burger5->setPhoto('burger-veggie.jpg');
        $p_burger5->setCategorie($catPlats);
        $p_burger5->setDispo(true);
        $p_burger5->setSurcoutMenu(0.00); // Sans surcoût
        $manager->persist($p_burger5);

        $p_burger6 = new Produit();
        $p_burger6->setNom('Mega Burger');
        $p_burger6->setDescription('Triple viande, bacon, oeuf.');
        $p_burger6->setPrix(10.50);
        $p_burger6->setPhoto('burger-mega.jpg');
        $p_burger6->setCategorie($catPlats);
        $p_burger6->setDispo(true);
        $p_burger6->setSurcoutMenu(2.50); // AVEC SURCOUT (3)
        $manager->persist($p_burger6);


        // --- 4. CRÉATION DES 3 ACCOMPAGNEMENTS ---
        
        $a_frites = new Produit();
        $a_frites->setNom('Frites');
        $a_frites->setDescription('Grandes frites salées.');
        $a_frites->setPrix(3.00);
        $a_frites->setPhoto('accompagnement-frites.jpg');
        $a_frites->setCategorie($catAccompagnements);
        $a_frites->setDispo(true);
        $a_frites->setSurcoutMenu(0.00);
        $manager->persist($a_frites);

        $a_potatoes = new Produit();
        $a_potatoes->setNom('Potatoes');
        $a_potatoes->setDescription('Belles potatoes épicées.');
        $a_potatoes->setPrix(3.20);
        $a_potatoes->setPhoto('accompagnement-potatoes.jpg');
        $a_potatoes->setCategorie($catAccompagnements);
        $a_potatoes->setDispo(true);
        $a_potatoes->setSurcoutMenu(0.00);
        $manager->persist($a_potatoes);
        
        $a_salade = new Produit();
        $a_salade->setNom('Petite Salade');
        $a_salade->setDescription('Salade verte, tomates, vinaigrette.');
        $a_salade->setPrix(2.50);
        $a_salade->setPhoto('accompagnement-salade.jpg');
        $a_salade->setCategorie($catAccompagnements);
        $a_salade->setDispo(true);
        $a_salade->setSurcoutMenu(0.00);
        $manager->persist($a_salade);


        // --- 5. CRÉATION DES 4 BOISSONS ---
       
        
        $b_coca = new Produit();
        $b_coca->setNom('Coca Cola');
        $b_coca->setDescription('33cl.');
        $b_coca->setPrix(2.50);
        $b_coca->setPhoto('boisson-coca.jpg');
        $b_coca->setCategorie($catBoissons);
        $b_coca->setDispo(true);
        $b_coca->setSurcoutMenu(0.00);
        $manager->persist($b_coca);

        $b_eau = new Produit();
        $b_eau->setNom('Eau Plate');
        $b_eau->setDescription('Eau filtrée 50cL.');
        $b_eau->setPrix(2.00);
        $b_eau->setPhoto('boisson-eau.jpg');
        $b_eau->setCategorie($catBoissons);
        $b_eau->setDispo(true);
        $b_eau->setSurcoutMenu(0.00);
        $manager->persist($b_eau);

        $b_sprite = new Produit();
        $b_sprite->setNom('Fanta');
        $b_sprite->setDescription('33cl.');
        $b_sprite->setPrix(2.50);
        $b_sprite->setPhoto('boisson-fanta.jpg');
        $b_sprite->setCategorie($catBoissons);
        $b_sprite->setDispo(false); // <-- PRODUIT NON DISPONIBLE
        $b_sprite->setSurcoutMenu(0.00);
        $manager->persist($b_sprite);

        $b_jus = new Produit();
        $b_jus->setNom('Jus d\'Orange');
        $b_jus->setDescription('25cl, pressé maison.');
        $b_jus->setPrix(3.50);
        $b_jus->setPhoto('boisson-orange.jpg');
        $b_jus->setCategorie($catBoissons);
        $b_jus->setDispo(true); 
        $b_jus->setSurcoutMenu(0.50);
        $manager->persist($b_jus);

        // --- 6. CRÉATION DU DESSERT ---

        $d_glace = new Produit();
        $d_glace->setNom('Glace');
        $d_glace->setDescription('Coupe glacée vanille.');
        $d_glace->setPrix(4.00);
        $d_glace->setPhoto('dessert-glace.jpg');
        $d_glace->setCategorie($catDesserts);
        $d_glace->setDispo(true);
        $d_glace->setSurcoutMenu(0.00);
        $manager->persist($d_glace);


        // --- 7. CRÉATION DE 2 MENUS ---
        
        $menuClassic = new Menu();
        $menuClassic->setNom('Menu Classic');
        $menuClassic->setDescription('Votre choix de burger, frites, et boisson.');
        $menuClassic->setPrixBase(9.90);
        $menuClassic->setPhoto('menu-classic.jpg');
        $manager->persist($menuClassic);


        $menuGrosseFaim = new Menu();
        $menuGrosseFaim->setNom('Menu Grosse Faim');
        $menuGrosseFaim->setDescription('Ajoutez un dessert à votre menu.');
        $menuGrosseFaim->setPrixBase(12.90);
        $menuGrosseFaim->setPhoto('menu-grosse-faim.jpg');
        $manager->persist($menuGrosseFaim);

        // --- 8. CRÉATION DES RÈGLES DE CHOIX pour ces menu ---
        
        //Menu Classic
        // Règle 1: 1 Plat
        $reglePlat = new RegleChoix();
        $reglePlat->setMenu($menuClassic);
        $reglePlat->setCategorie($catPlats);
        $reglePlat->setQuantiteNecessaire(1);
        $manager->persist($reglePlat);

        // Règle 2: 1 Accompagnement
        $regleAccompagnement = new RegleChoix();
        $regleAccompagnement->setMenu($menuClassic);
        $regleAccompagnement->setCategorie($catAccompagnements);
        $regleAccompagnement->setQuantiteNecessaire(1);
        $manager->persist($regleAccompagnement);

        // Règle 3: 1 Boisson
        $regleBoisson = new RegleChoix();
        $regleBoisson->setMenu($menuClassic);
        $regleBoisson->setCategorie($catBoissons);
        $regleBoisson->setQuantiteNecessaire(1);
        $manager->persist($regleBoisson);

        //Menu Grosse Faim
        // Règle 1: 1 Plat
        $reglePlatGF = new RegleChoix();
        $reglePlatGF->setMenu($menuGrosseFaim);
        $reglePlatGF->setCategorie($catPlats);
        $reglePlatGF->setQuantiteNecessaire(1);
        $manager->persist($reglePlatGF);

        // Règle 2: 1 Accompagnement
        $regleAccompagnementGF = new RegleChoix();
        $regleAccompagnementGF->setMenu($menuGrosseFaim);;
        $regleAccompagnementGF->setCategorie($catAccompagnements);
        $regleAccompagnementGF->setQuantiteNecessaire(1);
        $manager->persist($regleAccompagnementGF);

        // Règle 3: 1 Boisson
        $regleBoissonGF = new RegleChoix();
        $regleBoissonGF->setMenu($menuGrosseFaim);
        $regleBoissonGF->setCategorie($catBoissons);
        $regleBoissonGF->setQuantiteNecessaire(1);
        $manager->persist($regleBoissonGF);

        // Règle 4: 1 Dessert
        $regleDessertGF = new RegleChoix();
        $regleDessertGF->setMenu($menuGrosseFaim);
        $regleDessertGF->setCategorie($catDesserts);
        $regleDessertGF->setQuantiteNecessaire(1);
        $manager->persist($regleDessertGF);      



        // --- Finalisation ---
        $manager->flush();
    }
}