<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType; // Ajout pour nom/prenom

class UtilisateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Récupération de l'option 'is_new' passée par le contrôleur
        $isNew = $options['is_new'] ?? false;

        $builder
            // Champ Nom (obligatoire)
            ->add('nom', TextType::class, [
                'label' => 'Nom de famille',
                'attr' => ['placeholder' => 'Nom de famille'],
            ])
            // Champ Prénom (obligatoire)
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['placeholder' => 'Prénom'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['placeholder' => 'ex: utilisateur@wacdo.com']
            ])
            // Champ non mappé pour le mot de passe, utilisé pour le hachage dans le contrôleur
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                // Le champ est non mappé par défaut pour l'entité, car nous utilisons plainPassword
                'mapped' => false, 
                'required' => $isNew, // Requis uniquement à la création
                'first_options'  => [
                    // Le label change selon qu'on soit en création ou en édition
                    'label' => $isNew ? 'Mot de passe' : 'Nouveau mot de passe (laisser vide pour ne pas changer)',
                    'attr' => ['placeholder' => 'Entrez le mot de passe']
                ],
                'second_options' => [
                    'label' => 'Répéter le mot de passe',
                    'attr' => ['placeholder' => 'Confirmez le mot de passe']
                ],
                'invalid_message' => 'Les deux champs de mot de passe doivent correspondre.',
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'Rôles de l\'utilisateur',
                'choices'  => [
                    'Administrateur (ADMIN)' => 'ROLE_ADMIN',
                    'Accueil/Caisse (ACCUEIL)' => 'ROLE_ACCUEIL',
                    'Préparation (PREPARATION)' => 'ROLE_PREPARATION',
                ],
                'multiple' => true, 
                'expanded' => true, // Affichage sous forme de checkboxes
            ])
        ;
    }

    
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
            'is_new' => false, 
        ]);
        
        
        $resolver->setAllowedTypes('is_new', 'bool'); 
    }
}
