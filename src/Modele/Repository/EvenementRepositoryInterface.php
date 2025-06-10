<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Evenement;

interface EvenementRepositoryInterface extends EntityRepositoryInterface
{

    public function recupererParCodeSecret($code): ?Evenement;
    public function recupererMembres(int $idEvenement): Evenement;
    public function recupererDepenses(int $idEvenement) : Evenement;
    public function recupererMemebresEtDepense(int $idEvenement): Evenement;

    public function ajouterMembre(int $idEvenement, int $idMembre);
    public function effacerMembre(int $idEvenement, int $idMembre);
    public function recupererTableUtilisateursMoinsRelationsMembreParId(int $idEvenement) : array;

    public function creerQueryPourNonMembres(int $idEvenement) : void;

    public function recuperEvenementsDunMembreAvecMembre(int $idMembre) : array;
}