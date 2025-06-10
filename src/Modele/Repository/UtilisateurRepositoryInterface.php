<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface UtilisateurRepositoryInterface extends EntityRepositoryInterface
{
    public function recupererParLogin($login): ?Utilisateur;
    public function recupererParEmail($email): array;
    public function recupererUtilisateursOrdonnesPrenomNom(): array;
    public function recupererParNomOuPrenomLike(string $text, ?EntityRepository $repository = null): array;

    public function creerDataObject(string $login, ?string $email = null, ?string $nom = null, ?string $prenom = null, ?int $id = null);
}