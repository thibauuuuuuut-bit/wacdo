<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Menu;
use App\Entity\RegleChoix;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegleChoixType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Utilisation du champ unique 'quantiteNecessaire'
        $builder
            ->add('quantiteNecessaire', IntegerType::class, [
                'label' => 'Quantité nécessaire (nombre)',
                'attr' => ['min' => 1, 'placeholder' => 'Nombre d\'articles requis pour cette catégorie']
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie concernée par cette règle',
                'placeholder' => 'Sélectionnez la catégorie de produits',
                'attr' => ['class' => 'form-select']
            ])
            ->add('menu', EntityType::class, [
                'class' => Menu::class,
                'choice_label' => 'nom',
                'label' => 'Menu auquel s\'applique cette règle',
                'placeholder' => 'Sélectionnez le menu',
                'attr' => ['class' => 'form-select']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegleChoix::class,
        ]);
    }
}
