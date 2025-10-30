<?php

namespace App\Entity;

use App\Repository\RegleChoixRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RegleChoixRepository::class)]
class RegleChoix
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotBlank(message: 'La quantité nécessaire est requise.')]
    #[Assert\Positive(message: 'La quantité doit être supérieure à zéro pour un choix obligatoire.')]
    private ?int $quantiteNecessaire = null;


    #[ORM\ManyToOne(inversedBy: 'regleChoixs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Categorie $categorie = null;


    #[ORM\ManyToOne(inversedBy: 'regleChoixs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Menu $menu = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    // NOUVEAU GETTER/SETTER pour quantiteNecessaire
    public function getQuantiteNecessaire(): ?int
    {
        return $this->quantiteNecessaire;
    }

    public function setQuantiteNecessaire(int $quantiteNecessaire): static
    {
        $this->quantiteNecessaire = $quantiteNecessaire;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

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
}
