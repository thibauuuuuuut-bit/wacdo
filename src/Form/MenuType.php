<?php

namespace App\Form;

use App\Entity\Menu;
use App\Entity\RegleChoix; // <-- 1. AJOUT NÉCESSAIRE
use Symfony\Bridge\Doctrine\Form\Type\EntityType; // <-- 2. AJOUT NÉCESSAIRE
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\Image;

class MenuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['data']->getId() !== null; 

        $builder
            ->add('nom')
            ->add('description')
            ->add('prixBase', \Symfony\Component\Form\Extension\Core\Type\NumberType::class, [
                'scale' => 2,
                'html5' => true,
            ])
            
    
            ->add('regleChoixs', EntityType::class, [
                'class' => RegleChoix::class,
                // On crée une étiquette personnalisée pour la liste de choix
                'choice_label' => function(RegleChoix $regle) {
                    $categorieNom = $regle->getCategorie() ? $regle->getCategorie()->getNom() : 'N/D';
                    return $regle->getQuantiteNecessaire() . 'x ' . $categorieNom;
                },
                'multiple' => true,  // Permet la sélection multiple (CTRL+Clic)
                'expanded' => false, // Doit être 'false' pour un <select> (pas des checkboxes)
                'label' => 'Composition (Règles)',
                'required' => false,
                // 'by_reference' => false est crucial pour que Symfony
                // utilise addRegleChoix() et removeRegleChoix()
                'by_reference' => false, 
            ])

            ->add('imageFile', FileType::class, [
                'mapped' => false, 
                'required' => !$isEdit,
                'label' => 'Image du Menu (JPG, PNG)',
                'constraints' => [
                    new Image([
                        'maxSize' => '2048k',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image JPEG ou PNG valide.',
                    ])
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Menu::class,
        ]);
    }
}