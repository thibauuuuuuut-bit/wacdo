<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException; // C'est l'import manquant !
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    private string $targetDirectory;
    private SluggerInterface $slugger;

    public function __construct(string $targetDirectory, SluggerInterface $slugger)
    {
        $this->targetDirectory = $targetDirectory;
        $this->slugger = $slugger;
    }

    /**
     * Gère le déplacement du fichier et retourne le nouveau nom unique du fichier.
     *
     * @param UploadedFile $file Le fichier téléchargé.
     * @return string Le nom du fichier généré.
     * @throws FileException Si l'upload échoue.
     */
    public function upload(UploadedFile $file): string
    {
        // 1. Nettoyage du nom original
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        // On rend le nom sûr pour l'URL et les systèmes de fichiers
        $safeFilename = $this->slugger->slug($originalFilename);
        
        // 2. Création d'un nom unique avec l'extension
        $fileName = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

        try {
            // 3. Déplacement du fichier vers le répertoire cible
            $file->move($this->getTargetDirectory(), $fileName);
        } catch (FileException $e) {
            // Gérer les exceptions si l'upload échoue
            throw new \Exception("Erreur lors du déplacement du fichier : " . $e->getMessage());
        }

        return $fileName;
    }

    public function getTargetDirectory(): string
    {
        return $this->targetDirectory;
    }
}
