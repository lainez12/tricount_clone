<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Utilisateur;

interface ServiceUtilisateurInterface extends ServiceDataObjectInterface
{
    public function recupererParLogin(string $login, bool $eleveException = false);
    public function recupererParEmail(string $email): Utilisateur;
    public function verifierIdentifiantUtilisateur($login, $password) : array;

    public function hacherMotDePasse(string $mdp);
    public function recupererParNomOuPrenomOuLogin(string $text) : array;
    public function recupererUtilisateursOrdonnesPrenomNom();
    // public function envoyerMailConfirmationChangementEmail(string $nom, string $prenom, string $nouvelleAdresseEmail):

    public function mettreAJourProfilUtilisateur(int $idUtilisateur, string $mdpActuel, string $nouvelEmail, string $nouveauPrenom, string $nouveauNom, ?string $nouveauMdp = null, ?string $nouveauMdp2 = null): void;
    public function verificationDonneesNouveauUtilisateur(string $nom, string $prenom, string $login, string $email, ?string $mdp = null, ?string $mdp2 = null, ?int $idUtilisateurExistant = null);

    public function verifierTokenRenitialisationMDP(string $login, string $token);

}