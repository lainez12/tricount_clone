<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Evenement;

interface ServiceEvenementInterface extends ServiceDataObjectInterface
{
    public function recupererEvenementsUtilisateur(int $idMemebre);
    public function recupererEvenementParCodeSecret(string $codeSecret) : Evenement;
    public function recupererMembres(int $idEvenement): array;
    public function recupererDepenses(int $idEvenement): array;
    public function recupererEvenementComplet(int $idEvenement): Evenement;
    public function recupererParProprietaire(int $idProprietaire): array;
    public function ajouterMembre(int $idEvenement, string $login, ?int $id = null);
    public function retirerUtilisateurEvenement(int $idEvenement, string $login);
    public function recupererSiEstMembre(int $idEvenement, int $idMembre): Evenement;
    public function recupererSiEstProprietaire(int $idEvenement, int $idProprietaire): Evenement;

    public function recupererNoMembres(int $idEvenement) : array;

    public function recupererNonMembresLikeNomPrenomLogin(int $idEvenement, string $texte) : array;
}