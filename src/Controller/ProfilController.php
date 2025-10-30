<?php

namespace App\Controller;

// --- MODIFICATION 1 : On importe le bon nom de formulaire ---
use App\Form\ChangePasswordType; 
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; 
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; 
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profil')]
#[IsGranted('ROLE_USER')]
final class ProfilController extends AbstractController
{
    #[Route('/', name: 'app_profil_index', methods: ['GET', 'POST'])] 
    public function index(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        
        /** @var \App\Entity\Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

    
        $form = $this->createForm(ChangePasswordType::class);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $newPlainPassword = $form->get('plainPassword')->getData();

            $hashedPassword = $passwordHasher->hashPassword(
                $utilisateur,
                $newPlainPassword
            );

            $utilisateur->setPassword($hashedPassword);

            $entityManager->flush();

            $this->addFlash('success', 'Votre mot de passe a été mis à jour avec succès.');

            return $this->redirectToRoute('app_profil_index');
        }
        
        return $this->render('profil/index.html.twig', [
            'utilisateur' => $utilisateur,
            'passwordForm' => $form->createView(), 
        ]);
    }
}