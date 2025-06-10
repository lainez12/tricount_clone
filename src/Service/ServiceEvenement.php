<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;

class ServiceEvenement implements ServiceEvenementInterface 
{
    public function __construct(
        private EvenementRepositoryInterface $evenementRepository,
        private UtilisateurRepositoryInterface $utilisateurRepository,
        private DepenseRepositoryInterface $depenseRepository
    ){}

    public function recupererEvenementsUtilisateur(int $idMemebre){
        $e =  $this->evenementRepository->recuperEvenementsDunMembreAvecMembre($idMemebre);
        if (!$e){
            return [];
        }
        $evenements = [];
        foreach ($e as  $evenement){
            $evenements[] = $this->evenementRepository->recupererMembres($evenement->getId());
        }
        return $evenements;
    }

    public function recupererParId(int $id): ?DataObject {
        /** @var Evenement $evenement */
        $evenement = $this->evenementRepository->recupererParId($id);
        if(!$evenement) {
            throw new ServiceException("Evenement inexistant", 404, TypeMessageFlash::DANGER->value);
        }
        return $evenement;
    }

    public function recupererEvenementParCodeSecret(string $codeSecret) : Evenement {
        $evenement = $this->evenementRepository->recupererParCodeSecret($codeSecret);
        if(!$evenement) {
            throw new ServiceException("Evenement inexistant", 404,  TypeMessageFlash::DANGER->value);
        }
        return $evenement;
    }

    public function supprimerParId(int $id): bool
    {
        $this->evenementRepository->effacer($id);
        return true;
    }

    public function recupererTous(): array {
        return $this->evenementRepository->recupererTous();
    }

    public function creerInstanceDataObject($data): Evenement {
        $evenement = $this->evenementRepository->creerDataObject($data['titre']);
        if (isset($data['idProprietaire']))
            $evenement->setProprietaire($this->utilisateurRepository->creerDataObject(login: '',id: $data['idProprietaire']));
        return $evenement;
    }

    /**
     * @param Evenement $dataObject
     */
    public function enregistrerDansBD(DataObject $dataObject) {
        $this->evenementRepository->creer($dataObject);
    }

    public function mettreAJourDansBD(DataObject $dataObject, $id)
    {
        $this->evenementRepository->miseAJour($dataObject, $id);
    }

    /**
     * @param int $idEvenement
     * @return Utilisateur[]
     */
    public function recupererMembres(int $idEvenement): array {
        $evenement = $this->evenementRepository->recupererMembres($idEvenement);
        $membres = $evenement->getMembres();
        return $membres;
    }

    /**
     * @param int $idEvenement
     * @return Depense[]
     */
    public function recupererDepenses(int $idEvenement): array
    {
        $depenses = $this->depenseRepository->recupererPartirIdEvenementAvecParticipants($idEvenement);
        return $depenses;
    }

    public function recupererEvenementComplet(int $idEvenement): Evenement
    {
        return $this->evenementRepository->recupererMemebresEtDepense($idEvenement);
    }

    public function recupererParProprietaire(int $idProprietaire): array
    {
        $evenements = $this->evenementRepository->recupererTousParAttribut('idProprietaire', $idProprietaire);
        if (empty($evenements))
            $evenements = [];
        return $evenements;
    }

    public function ajouterMembre(int $idEvenement, string $login, ?int $id = null) {
        if (empty($id)){
            $utilisateur = $this->utilisateurRepository->recupererParLogin($login);
            if (!$utilisateur){
                throw new ServiceException("Utilisateur inexistant", 404, TypeMessageFlash::DANGER->value);
            }
            $this->evenementRepository->ajouterMembre($idEvenement, $utilisateur->getId());
        }
        else {
            $this->evenementRepository->ajouterMembre($idEvenement, $id);
        }
    }

    public function retirerUtilisateurEvenement(int $idEvenement, string $login)
    {
        $utilisateur = $this->utilisateurRepository->recupererParLogin($login);
        if (!$utilisateur){
            throw new ServiceException("Utilisateur introuvable", 404, TypeMessageFlash::DANGER->value);
        }
        $evenement= $this->evenementRepository->recupererMembres($idEvenement);
        if($evenement->estProprietaire($login)) {
            throw new ServiceException("Vous ne pouvez pas quitter cet événement.", 403,TypeMessageFlash::DANGER->value);
        }
        if(!$evenement->estMembre($login)) {
            throw new ServiceException("Vous n'appartenez pas à cet événement.", 403, TypeMessageFlash::DANGER->value);
        }
        $this->evenementRepository->effacerMembre($idEvenement, $utilisateur->getId());
    }

    public function recupererSiEstMembre(int $idEvenement, int $idMembre): Evenement
    {
        $e = $this->evenementRepository->recupererMembres($idEvenement);
        if(!$e->estMembre($idMembre)) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement.", 403, TypeMessageFlash::DANGER->value);
        }
        return $e;
    }

    public function recupererSiEstProprietaire(int $idEvenement, int $idProprietaire): Evenement
    {
        $e = $this->evenementRepository->recupererMembres($idEvenement);
        if(!$e->getProprietaire()->getId() == $idProprietaire) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement.", 403, TypeMessageFlash::DANGER->value);
        }
        return $e;
    }

    public function recupererParIdSiEstParticipant(int $idEvenement, int $idUtilisateur): Depense
    {
        $evenement = $this->evenementRepository->recupererMemebresEtDepense($idEvenement);
        if (!$evenement->estMembre($idUtilisateur)) {
            throw new ServiceException("Vous ne particpez pas à cet événement.", 403, TypeMessageFlash::WARNING->value);
        }
        return $evenement;
    }

    public function recupererNoMembres(int $idEvenement) : array
    {
        $utilisateurs = $this->evenementRepository->recupererTableUtilisateursMoinsRelationsMembreParId($idEvenement);
        if (empty($utilisateurs))
            return [];
        return $utilisateurs;
    }

    public function recupererNonMembresLikeNomPrenomLogin(int $idEvenement, string $texte) : array
    {
        $this->evenementRepository->creerQueryPourNonMembres($idEvenement);
        return $this->utilisateurRepository->recupererParNomOuPrenomLike($texte, $this->evenementRepository);
    }

}