<?php

namespace App\Entity;

use App\Repository\MenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File; // NOUVEAU : Pour le champ d'upload

#[ORM\Entity(repositoryClass: MenuRepository::class)]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixBase = null;

    // Champ mappé qui stocke le NOM DU FICHIER sur le serveur
    #[ORM\Column(length: 255)]
    private ?string $photo = null; 

    /**
     * @var Collection<int, RegleChoix>
     */
    #[ORM\OneToMany(targetEntity: RegleChoix::class, mappedBy: 'menu')]
    private Collection $regleChoixs;

    /**
     * @var Collection<int, LigneCommande>
     */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'menu')]
    private Collection $ligneCommandes;

    // CHAMP NON MAPPÉ (Transient property) pour le formulaire d'upload
    private ?File $imageFile = null; 

    public function __construct()
    {
        $this->regleChoixs = new ArrayCollection();
        $this->ligneCommandes = new ArrayCollection();
    }
    
    
    public function __toString(): string
    {
        return $this->nom ?? '';
    }
    
    // --- ACCESSEURS POUR IMAGEFILE (TRÈS IMPORTANT) ---

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrixBase(): ?string
    {
        return $this->prixBase;
    }

    public function setPrixBase(string $prixBase): static
    {
        $this->prixBase = $prixBase;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(string $photo): static
    {
        $this->photo = $photo;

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
            $regleChoix->setMenu($this);
        }

        return $this;
    }

    public function removeRegleChoix(RegleChoix $regleChoix): static
    {
        if ($this->regleChoixs->removeElement($regleChoix)) {
            // set the owning side to null (unless already changed)
            if ($regleChoix->getMenu() === $this) {
                $regleChoix->setMenu(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, LigneCommande>
     */
    public function getLigneCommandes(): Collection
    {
        return $this->ligneCommandes;
    }

    public function addLigneCommande(LigneCommande $ligneCommande): static
    {
        if (!$this->ligneCommandes->contains($ligneCommande)) {
            $this->ligneCommandes->add($ligneCommande);
            $ligneCommande->setMenu($this);
        }

        return $this;
    }

    public function removeLigneCommande(LigneCommande $ligneCommande): static
    {
        if ($this->ligneCommandes->removeElement($ligneCommande)) {
            // set the owning side to null (unless already changed)
            if ($ligneCommande->getMenu() === $this) {
                $ligneCommande->setMenu(null);
            }
        }

        return $this;
    }
}
