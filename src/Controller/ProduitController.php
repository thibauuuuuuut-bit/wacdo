<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Repository\ProduitRepository;
use App\Service\FileUploader; // Import du service d'upload
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\Exception\FileException; // Pour attraper l'exception de l'uploader

#[Route('/admin/produit')]
#[IsGranted('ROLE_ADMIN')]
class ProduitController extends AbstractController
{
    // Index est accessible à tous les administrateurs
    #[Route('/', name: 'app_produit_index', methods: ['GET'])]
    public function index(ProduitRepository $produitRepository): Response
    {
        return $this->render('produit/index.html.twig', [
            'produits' => $produitRepository->findAll(),
        ]);
    }

    // Création d'un nouveau produit
    #[Route('/new', name: 'app_produit_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, FileUploader $fileUploader): Response
    {
        $produit = new Produit();
        // Passage de l'option 'is_new' pour rendre le champ imageFile requis dans le FormType
        $form = $this->createForm(ProduitType::class, $produit, ['is_new' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Récupère le fichier uploadé via le champ non mappé 'imageFile'
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                try {
                    // Utilise le service pour uploader le fichier
                    $fileName = $fileUploader->upload($imageFile);
                    // Stocke le nom du fichier dans la propriété 'photo' de l'entité
                    $produit->setPhoto($fileName);
                } catch (FileException $e) {
                    // Gérer l'erreur d'upload (par exemple, logger l'erreur et afficher un message à l'utilisateur)
                    $this->addFlash('error', "Une erreur est survenue lors du téléchargement de l'image : " . $e->getMessage());
                    return $this->redirectToRoute('app_produit_new');
                }
            } else {
                // Cette branche ne devrait pas être atteinte car 'required' => true en mode new, mais par sécurité
                $this->addFlash('error', 'L\'image du produit est obligatoire.');
                return $this->redirectToRoute('app_produit_new');
            }

            $entityManager->persist($produit);
            $entityManager->flush();

            $this->addFlash('success', 'Le produit a été créé avec succès.');
            return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/new.html.twig', [
            'produit' => $produit,
            'form' => $form,
        ]);
    }

    // Affichage d'un produit (non modifié)
    #[Route('/{id}', name: 'app_produit_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        return $this->render('produit/show.html.twig', [
            'produit' => $produit,
        ]);
    }

    // Modification d'un produit
    #[Route('/{id}/edit', name: 'app_produit_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager, FileUploader $fileUploader): Response
    {
        // Passage de l'option 'is_new' => false (par défaut) pour rendre le champ imageFile optionnel
        $form = $this->createForm(ProduitType::class, $produit, ['is_new' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            
            if ($imageFile) {
                try {
                    // 1. Uploader la nouvelle image
                    $fileName = $fileUploader->upload($imageFile);
                    
                    // 2. Optionnel : Supprimer l'ancienne image si elle existe (logique omise pour la simplicité, mais recommandée en prod)
                    
                    // 3. Stocker le nouveau nom de fichier dans l'entité
                    $produit->setPhoto($fileName);
                    
                } catch (FileException $e) {
                    $this->addFlash('error', "Une erreur est survenue lors du téléchargement de l'image : " . $e->getMessage());
                    return $this->redirectToRoute('app_produit_edit', ['id' => $produit->getId()]);
                }
            }
            // Si $imageFile est null, $produit->getPhoto() garde l'ancienne valeur, ce qui est correct.

            $entityManager->flush();

            $this->addFlash('success', 'Le produit a été mis à jour avec succès.');
            return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('produit/edit.html.twig', [
            'produit' => $produit,
            'form' => $form,
        ]);
    }

    // Suppression d'un produit 
    #[Route('/{id}', name: 'app_produit_delete', methods: ['POST'])]
    public function delete(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$produit->getId(), $request->getPayload()->get('_token'))) {
            
            
            $entityManager->remove($produit);
            $entityManager->flush();
            $this->addFlash('success', 'Le produit a été supprimé.');
        }

        return $this->redirectToRoute('app_produit_index', [], Response::HTTP_SEE_OTHER);
    }
}
