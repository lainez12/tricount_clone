<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Modele\HTTP\Session;

class ConnexionUtilisateur implements ConnexionUtilisateurInterface
{
    private string $cleConnexion = "_utilisateurConnecte";
    private string $cleLogin = "loginUtilisateurConnecte";

    public function connecter(int $idUtilisateur, string $login): void
    {
        $session = Session::getInstance();
        $session->enregistrer($this->cleConnexion, $idUtilisateur);
        $session->enregistrer($this->cleLogin, $login);
    }

    public function estConnecte(): bool
    {
        $session = Session::getInstance();
        return $session->contient($this->cleConnexion);
    }

    public function deconnecter() : void
    {
        $session = Session::getInstance();
        $session->supprimer($this->cleConnexion);
    }

    public function getIdUtilisateurConnecte(): ?int
    {
        $session = Session::getInstance();
        if ($session->contient($this->cleConnexion)) {
            return $session->lire($this->cleConnexion);
        } else
            return null;
    }

    public function estUtilisateur($login): bool
    {
        return ($this->estConnecte() &&
            $this->getIdUtilisateurConnecte() == $login
        );
    }

    public function getLoginUtilisateurConnecte(): ?String
    {
        $session = Session::getInstance();
        if ($session->contient($this->cleLogin)) {
            return $session->lire($this->cleLogin);
        } else
            return null;
    }
}
