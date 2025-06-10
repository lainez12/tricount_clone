<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\Depense;

interface ServiceDepenseInterface extends ServiceDataObjectInterface
{
    public function verifierParticipantsEvenement(array $loginParticipants, $evenement);

    public function creerDepenseAvecParticiapants(string $titre, float $montant, string $loginPayeur, array $loginParticipants, int $idEvenement, ?string $localisationXY = null);

    public function recupererParticipants(int $id) : array;

    public function ajouterParticipants(int $idDepense, string $login);

    public function changerPayeur(int $id, string $login) : Depense;

    public function editerDepense(Depense $depense, string $titre, float $montant, int $payeur, array $participants);

    public function recupererParIdSiEstParticipant(int $idDepense, int $idParticipant): Depense;

    public function modifierMontantDepense(int $idDepense, float $montant) : void;

    public function modifierTitreDepense(int $idDepense, string $titre) : void;

    public function recupererDepensesPartirDunEvenement(int $idEvenement) : array;
}