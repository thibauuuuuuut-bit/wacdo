<?php

namespace App\Controller;

use App\Entity\RegleChoix;
use App\Form\RegleChoixType;
use App\Repository\RegleChoixRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[Route('/admin/reglechoix')]
#[IsGranted('ROLE_ADMIN')]
class RegleChoixController extends AbstractController
{

    #[Route('/', name: 'app_regle_choix_index', methods: ['GET'])]
    public function index(RegleChoixRepository $regleChoixRepository): Response
    {
        return $this->render('regle_choix/index.html.twig', [
            'regle_choixs' => $regleChoixRepository->findAll(),
        ]);
    }

    // URL de création 
    #[Route('/new', name: 'app_regle_choix_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $regleChoix = new RegleChoix();
        $form = $this->createForm(RegleChoixType::class, $regleChoix);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($regleChoix);
            $entityManager->flush();

            // Message flash pour la confirmation
            $this->addFlash('success', 'La nouvelle règle de choix a été créée avec succès.');

            return $this->redirectToRoute('app_regle_choix_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('regle_choix/new.html.twig', [
            'regle_choix' => $regleChoix,
            'form' => $form,
        ]);
    }

    // L'URL de détail sera maintenant /admin/reglechoix/{id}
    #[Route('/{id}', name: 'app_regle_choix_show', methods: ['GET'])]
    public function show(RegleChoix $regleChoix): Response
    {
        return $this->render('regle_choix/show.html.twig', [
            'regle_choix' => $regleChoix,
        ]);
    }

    // URL de modification 
    #[Route('/{id}/edit', name: 'app_regle_choix_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, RegleChoix $regleChoix, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(RegleChoixType::class, $regleChoix);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            // Message flash pour la confirmation
            $this->addFlash('success', 'La règle de choix a été mise à jour avec succès.');

            return $this->redirectToRoute('app_regle_choix_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('regle_choix/edit.html.twig', [
            'regle_choix' => $regleChoix,
            'form' => $form,
        ]);
    }

    // URL de suppression
    #[Route('/{id}', name: 'app_regle_choix_delete', methods: ['POST'])]
    public function delete(Request $request, RegleChoix $regleChoix, EntityManagerInterface $entityManager): Response
    {
        // Vérification du jeton CSRF
        if ($this->isCsrfTokenValid('delete' . $regleChoix->getId(), $request->request->get('_token'))) {
            $entityManager->remove($regleChoix);
            $entityManager->flush();

            // Message flash pour la confirmation
            $this->addFlash('success', 'La règle de choix a été supprimée avec succès.');
        }

        return $this->redirectToRoute('app_regle_choix_index', [], Response::HTTP_SEE_OTHER);
    }
}
