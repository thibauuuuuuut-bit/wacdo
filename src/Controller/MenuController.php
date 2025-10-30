<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Form\MenuType;
use App\Repository\MenuRepository;
use App\Service\FileUploader; // NOUVEAU : Import du service d'upload
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted; // Pour sécuriser l'accès

#[Route('/admin/menu')]
#[IsGranted('ROLE_ADMIN')]
class MenuController extends AbstractController
{
    // Injection du service FileUploader dans le constructeur
    public function __construct(private FileUploader $fileUploader)
    {
    }

    #[Route('/', name: 'app_menu_index', methods: ['GET'])]
    public function index(MenuRepository $menuRepository): Response
    {
        return $this->render('menu/index.html.twig', [
            'menus' => $menuRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_menu_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $menu = new Menu();
        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            // --- LOGIQUE D'UPLOAD NOUVELLE ---
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                // Upload du fichier et récupération du nom de fichier généré
                $fileName = $this->fileUploader->upload($imageFile);
                // Mise à jour de la propriété 'photo' de l'entité avec le nom du fichier
                $menu->setPhoto($fileName);
            }
            // --- FIN LOGIQUE D'UPLOAD ---
            
            $entityManager->persist($menu);
            $entityManager->flush();

            $this->addFlash('success', 'Le menu a été créé avec succès.');
            return $this->redirectToRoute('app_menu_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/new.html.twig', [
            'menu' => $menu,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_show', methods: ['GET'])]
    public function show(Menu $menu): Response
    {
        return $this->render('menu/show.html.twig', [
            'menu' => $menu,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_menu_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Menu $menu, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            // --- LOGIQUE D'UPLOAD MISE À JOUR ---
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                // Optionnel : Vous pouvez ajouter ici une logique pour supprimer l'ancienne image si elle existe
                
                // Upload du nouveau fichier
                $fileName = $this->fileUploader->upload($imageFile);
                
                // Mise à jour de la propriété 'photo'
                $menu->setPhoto($fileName);
            }
            // --- FIN LOGIQUE D'UPLOAD MISE À JOUR ---
            
            $entityManager->flush();

            $this->addFlash('success', 'Le menu a été mis à jour avec succès.');
            return $this->redirectToRoute('app_menu_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/edit.html.twig', [
            'menu' => $menu,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_delete', methods: ['POST'])]
    public function delete(Request $request, Menu $menu, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$menu->getId(), $request->request->get('_token'))) {
            
            
            $entityManager->remove($menu);
            $entityManager->flush();
            $this->addFlash('success', 'Le menu a été supprimé.');
        }

        return $this->redirectToRoute('app_menu_index', [], Response::HTTP_SEE_OTHER);
    }
}
