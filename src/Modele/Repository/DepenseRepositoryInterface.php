<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface DepenseRepositoryInterface extends EntityRepositoryInterface
{

    public function ajouterParticipants(array $utilisateurs, int $idDepense);

    public function creerDataObject(float $montant,string $titre,int $idPayeur, int $idEvenent, ?string $localisationXY = null) : Depense;

    public function recupererDepenseAvecParticipants(int $idDepense) : Depense;

    public function recupererPartirIdEvenementAvecParticipants(int $idEvenement) : array;

    public function effacerParticipant(int $idEvenement, int $idParticipant) : void;
}