<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\Repository\DepenseRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\EvenementRepositoryInterface;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use DateTime;

class ServiceDepense implements ServiceDepenseInterface
{
    public function __construct(
        private EvenementRepositoryInterface $evenementRepository,
        private UtilisateurRepositoryInterface $utilisateurRepository,
        private DepenseRepositoryInterface $depenseRepository
    ){}

    public function verifierParticipantsEvenement(array $loginParticipants, $evenement) {
        $participantsObj = [];

        foreach ($loginParticipants as $loginParticipant) {
            $utilisateur = $this->utilisateurRepository->recupererParLogin($loginParticipant);
            if(!$utilisateur) {
                throw new ServiceException("Un des participants affecté à la dépense n'existe pas.", 404, TypeMessageFlash::DANGER->value);
            }
            if(!$evenement->estMembre($utilisateur->getLogin())) {
                throw new ServiceException("Un des participants affecté à la dépense n'est pas membre de l'événement.", 403, TypeMessageFlash::DANGER->value);
            }
            $participantsObj[] = $utilisateur;
        }

        return $participantsObj;
    }

    public function creerDepenseAvecParticiapants(string $titre, float $montant, string $loginPayeur, array $loginParticipants, int $idEvenement, ?string $localisationXY = null) {
        $evenement = $this->evenementRepository->recupererMembres($idEvenement);
        if (!$evenement) {
            throw new ServiceException("Événement inexistant", 404, TypeMessageFlash::DANGER->value);
        }

        $payeur = $this->utilisateurRepository->recupererParLogin($loginPayeur);
        $loginsMembres = array_map(function ($membre) {
            return $membre->getLogin();
        }, $evenement->getMembres());
        if (!$payeur || !in_array($payeur->getLogin(),$loginsMembres)) {
            throw new ServiceException("Le payeur n'existe pas ou n'est pas membre de l'événement", 404, TypeMessageFlash::DANGER->value);
        }

        $participants = $this->verifierParticipantsEvenement($loginParticipants, $evenement);

        $depense = new Depense(
            montant: floatval($montant),
            titre: $titre,
            date: new DateTime(),
            payeur: $payeur,
            evenement: $evenement,
            locationXY: $localisationXY
        );

        $this->enregistrerDansBD($depense);
        $depenseId = $this->depenseRepository->getDernierId();
        $this->depenseRepository->ajouterParticipants($participants, $depenseId);
        return true;
    }

    public function recupererTous(): array
    {
        return $this->depenseRepository->recupererTous();
    }

    public function recupererParId(int $id): ?DataObject
    {
        $depense = $this->depenseRepository->recupererParId($id);
        if(!$depense) {
            throw new ServiceException("Depense inexistant", 404, TypeMessageFlash::DANGER->value);
        }
        return $depense;
    }

    public function recupererParIdSiEstParticipant(int $idDepense, int $idParticipant): Depense
    {
        $depense = $this->depenseRepository->recupererDepenseAvecParticipants($idDepense);
        $evenement = $this->evenementRepository->recupererMembres($depense->getEvenement()->getId());
        $participants = $evenement->getMembres();
        $idsParticipants = array_map(function ($participant) {
            return $participant->getId();
        }, $participants);
        if(!in_array($idParticipant,$idsParticipants)) {
            throw new ServiceException("Vous n'avez pas de droits d'éditions sur cet événement", 403, TypeMessageFlash::DANGER->value);
        }
        return $depense;
    }

    public function supprimerParId(int $id): bool
    {
        $this->depenseRepository->effacer($id);
        return true;
    }

    public function creerInstanceDataObject($data): DataObject
    {
        return $this->depenseRepository->creerDataObject($data['montant'], $data['titre'], $data['idPayeur'], $data['evenement']);
    }

    public function enregistrerDansBD(DataObject $dataObject)
    {
        $this->depenseRepository->creer($dataObject);
    }

    public function mettreAJourDansBD(DataObject $dataObject, $id)
    {
        $participants = $this->recupererParticipants($id);
        $this->depenseRepository->miseAjour($dataObject, $id);
        foreach ($participants as $participant) {
            $this->depenseRepository->effacerParticipant($id,$participant->getId());
        }
        foreach ( $dataObject->getParticipants() as $participant) {
                $this->ajouterParticipants($id,$participant->getLogin());
        }
    }

    public function recupererParticipants(int $id) : array
    {
        /** @var Depense $depense*/
        $depense = $this->depenseRepository->recupererDepenseAvecParticipants($id);
        return $depense->getParticipants() ?? array();
    }

    public function ajouterParticipants(int $idDepense, string $login)
    {
        $participant = $this->utilisateurRepository->recupererParLogin($login);
        $this->depenseRepository->ajouterParticipants([$participant],$idDepense);
    }

    public function changerPayeur(int $id, string $login) : Depense
    {
        $payeur = $this->utilisateurRepository->recupererParLogin($login);
        /** @var Depense $depense*/
        $depense = $this->depenseRepository->recupererParId($id);
        $depense->setPayeur($payeur);
        $this->depenseRepository->miseAJour($depense,$id);
        return $depense;
    }

    public function editerDepense(Depense $depense, string $titre, float $montant, int $payeur, array $participants)
    {
        if(!$titre || !$montant || !$payeur || !$participants) {
            throw new ServiceException("Attribut manquant", 400, TypeMessageFlash::WARNING->value);
        }

        if(empty($participants)) {
            throw new ServiceException("Il faut au moins un participant.", 400, TypeMessageFlash::WARNING->value);
        }

        $depense->setTitre($titre);
        $depense->setMontant($montant);

        $payeurObj = $this->utilisateurRepository->recupererParId($payeur);
        if(!$payeurObj) {
            throw new ServiceException("Le payeur n'existe pas.", 404, TypeMessageFlash::WARNING->value);
        }
        $evenementBD = $this->evenementRepository->recupererMembres($depense->getEvenement()->getId());
        if(!$evenementBD->estMembre($payeurObj->getLogin())) {
            throw new ServiceException("Le payeur n'est pas membre de l'événement.", 403, TypeMessageFlash::WARNING->value);
        }

        $depense->setPayeur($payeurObj);

        $participantsObj = $this->verifierParticipantsEvenement($participants, $evenementBD);
        if(!$participantsObj) {
            throw new ServiceException("Un des membres affecté à la dépense n'existe pas ou n'est pas membre de l'événement.", 400, TypeMessageFlash::WARNING->value);
        }

        $depense->setParticipants($participantsObj);
        return $depense;
    }

    public function modifierMontantDepense(int $idDepense, float $montant) : void
    {
        if ($montant < 0) {
            throw new ServiceException("Le montant ne peut pas être négative", 500, TypeMessageFlash::WARNING->value);
        }
        /** @var Depense $depense*/
        $depense = $this->depenseRepository->recupererParId($idDepense);
        $depense->setMontant($montant);
        $this->depenseRepository->miseAJour($depense,$idDepense);
    }

    public function recupererDepensesPartirDunEvenement(int $idEvenement) : array
    {
        $depenses =  $this->depenseRepository->recupererPartirIdEvenementAvecParticipants($idEvenement);
        return $depenses;
    }

    public function modifierTitreDepense(int $idDepense, string $titre): void
    {
        if (empty($titre)) {
            throw new ServiceException("Le titre ne peut pas être vide", 400, TypeMessageFlash::WARNING->value);
        }
        /** @var Depense $depense*/
        $depense = $this->depenseRepository->recupererParId($idDepense);
        $depense->setTitre($titre);
        $this->depenseRepository->miseAJour($depense, $idDepense);
    }
}