<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Modele\HTTP\Cookie;
use App\VeryBadSplit\Modele\HTTP\Session;

class ConnexionUtilisateurJWT implements ConnexionUtilisateurInterface
{
    private string $cleConnexion = "_utilisateurConnecte";
    private string $cleLogin = "loginUtilisateurConnecte";

    public function connecter(int $idUtilisateur, string $login): void
    {
        Cookie::enregistrer("auth_token", JsonWebToken::encoder(["idUtilisateur" => $idUtilisateur]));
    }

    public function estConnecte(): bool
    {
        return !is_null($this->getIdUtilisateurConnecte());
    }

    public function deconnecter(): void
    {
        if (Cookie::contient("auth_token"))
            Cookie::supprimer("auth_token");
    }

    public function getIdUtilisateurConnecte(): ?int
    {
        if (Cookie::contient("auth_token")) {
            $jwt = Cookie::lire("auth_token");
            $donnees = JsonWebToken::decoder($jwt);
            return $donnees["idUtilisateur"] ?? null;
        } else
            return null;
    }

    public function getLoginUtilisateurConnecte(): ?string
    {
        $session = Session::getInstance();
        if ($session->contient($this->cleLogin)) {
            return $session->lire($this->cleLogin);
        } else
            return null;
    }
}