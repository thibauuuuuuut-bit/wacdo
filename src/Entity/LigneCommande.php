<?php

namespace App\Entity;

use App\Repository\LigneCommandeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert; 
use Symfony\Component\Validator\Context\ExecutionContextInterface; // IMPORT MANQUANT AJOUTÉ

#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $quantite = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixUnitaire = null;

    #[ORM\Column(nullable: true)]
    private ?int $groupeMenu = null;

    #[ORM\ManyToOne(inversedBy: 'ligneCommandes')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Commande $commande = null;

    #[ORM\ManyToOne(inversedBy: 'ligneCommandes')]
    private ?Menu $menu = null;

    #[ORM\ManyToOne(inversedBy: 'ligneCommandes')]
    private ?Produit $produit = null;


    // AJOUT : Méthode de validation pour s'assurer qu'une ligne ne référence qu'un seul type d'article.
    /**
     * @Assert\Callback
     */
    public function validate(ExecutionContextInterface $context, mixed $payload): void
    {
        if ($this->menu !== null && $this->produit !== null) {
            $context->buildViolation('Une ligne de commande ne peut être associée à la fois à un menu et à un produit.')
                ->atPath('produit')
                ->addViolation();
        }
        
        if ($this->menu === null && $this->produit === null) {
            $context->buildViolation('Une ligne de commande doit être associée à un menu ou à un produit.')
                ->atPath('produit')
                ->addViolation();
        }
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;
        return $this;
    }

    public function getPrixUnitaire(): ?string
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(string $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;
        return $this;
    }

    public function getGroupeMenu(): ?int
    {
        return $this->groupeMenu;
    }

    public function setGroupeMenu(?int $groupeMenu): static
    {
        $this->groupeMenu = $groupeMenu;
        return $this;
    }

    public function getCommande(): ?Commande
    {
        return $this->commande;
    }

    public function setCommande(?Commande $commande): static
    {
        $this->commande = $commande;
        return $this;
    }

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;
        return $this;
    }

    public function getProduit(): ?Produit
    {
        return $this->produit;
    }

    public function setProduit(?Produit $produit): static
    {
        $this->produit = $produit;
        return $this;
    }
}
