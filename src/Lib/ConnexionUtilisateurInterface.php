<?php

namespace App\VeryBadSplit\Lib;

interface ConnexionUtilisateurInterface
{
    public function connecter(int $idUtilisateur, string $login): void;

    public function estConnecte(): bool;

    public function deconnecter(): void;

    public function getIdUtilisateurConnecte(): ?int;

    public function getLoginUtilisateurConnecte(): ?string;

    //public function estUtilisateur($login): bool;
}