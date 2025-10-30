<?php

namespace App\Entity;

use App\Repository\CategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CategorieRepository::class)]
class Categorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    
    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    /**
     * @var Collection<int, Produit>
     */
    // Relation avec les Produits
    #[ORM\OneToMany(targetEntity: Produit::class, mappedBy: 'categorie')]
    private Collection $produits;

    /**
     * @var Collection<int, RegleChoix>
     */
    // Relation avec les Règles de Choix (pour la composition des menus)
    #[ORM\OneToMany(targetEntity: RegleChoix::class, mappedBy: 'categorie')]
    private Collection $regleChoixs;


    public function __construct()
    {
        $this->produits = new ArrayCollection();
        $this->regleChoixs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

   
    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    /**
     * @return Collection<int, Produit>
     */
    public function getProduits(): Collection
    {
        return $this->produits;
    }

    public function addProduit(Produit $produit): static
    {
        if (!$this->produits->contains($produit)) {
            $this->produits->add($produit);
            // setCategorie() est en camelCase
            $produit->setCategorie($this);
        }

        return $this;
    }

    public function removeProduit(Produit $produit): static
    {
        if ($this->produits->removeElement($produit)) {
            // set the owning side to null (unless already changed)
            if ($produit->getCategorie() === $this) {
                $produit->setCategorie(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, RegleChoix>
     */
    public function getRegleChoixs(): Collection
    {
        return $this->regleChoixs;
    }

    public function addRegleChoix(RegleChoix $regleChoix): static
    {
        if (!$this->regleChoixs->contains($regleChoix)) {
            $this->regleChoixs->add($regleChoix);
            $regleChoix->setCategorie($this);
        }

        return $this;
    }

    public function removeRegleChoix(RegleChoix $regleChoix): static
    {
        if ($this->regleChoixs->removeElement($regleChoix)) {
            // set the owning side to null (unless already changed)
            if ($regleChoix->getCategorie() === $this) {
                $regleChoix->setCategorie(null);
            }
        }

        return $this;
    }
}
