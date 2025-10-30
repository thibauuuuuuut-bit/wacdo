<?php

namespace App\Form;

use App\Entity\Produit;
use App\Entity\Categorie; // Nécessaire pour le champ Categorie
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType; // Ajout important pour le champ de fichier
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du produit',
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (€)',
                'scale' => 2, // 2 décimales pour les prix
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
            ])
        
            // 'imageFile' est le champ non mappé dans l'entité Produit
            ->add('imageFile', FileType::class, [
                'label' => 'Image (JPEG, PNG)',
                // On ne mappe pas ce champ à la BDD directement
                'mapped' => false,
                // Le champ n'est pas requis lors de l'édition d'un produit
                'required' => $options['is_new'], // Rendu requis uniquement à la création
                
                // contraintes de validation
                'constraints' => [
                    // Si le champ est soumis (et donc requis), valider le fichier
                    new File([
                        'maxSize' => '1024k',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger un fichier image valide (JPEG ou PNG).',
                    ]),
                ],
            ])
            // On laisse le champ 'photo' hors du formulaire, il sera géré en coulisse par le contrôleur
            ->add('dispo', null, [
                'label' => 'Disponible',
            ])
            ->add('surcoutMenu', NumberType::class, [
                'label' => 'Surcoût en menu (€)',
                'scale' => 2,
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'label' => 'Catégorie',
                'placeholder' => 'Choisissez une catégorie',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez sélectionner une catégorie.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
            // Option personnalisée pour gérer le champ requis à la création
            'is_new' => false, 
        ]);
    }
}
