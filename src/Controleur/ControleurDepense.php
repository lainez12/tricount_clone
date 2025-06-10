<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ContexteRedirection;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\ServiceDepenseInterface;
use App\VeryBadSplit\Service\ServiceEvenementInterface;
use App\VeryBadSplit\Service\ServiceUtilisateurInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurDepense extends ControleurGenerique
{
    public function __construct(Environment $twig, #[Autowire('@url_generator')] UrlGenerator $urlGenerator, #[Autowire('@connexion_utilisateur')] ConnexionUtilisateurInterface $connexionUtilisateur, private ServiceDepenseInterface $serviceDepense, private ServiceEvenementInterface $serviceEvenement, private ServiceUtilisateurInterface $serviceUtilisateur)
    {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateur);
    }

    #[Route(path: '/depense/creation/{idEvenement}', name: 'afficherFormulaireCreationDepense', methods: ['GET'])]
    public  function afficherFormulaireCreationDepense(int $idEvenement): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute("afficherListeMesEvenements");
        $evenement = $this->serviceEvenement->recupererParId($idEvenement);
        $membres = $this->serviceEvenement->recupererMembres($idEvenement);

        return self::afficherTwig('depense/formulaireCreationDepense.html.twig', [
            "pagetitle" => "Ajout d'une dépense",
            "evenement" => $evenement,
            "membres" => $membres,
        ]);
    }

    #[Route(path: '/depense/creation', name: 'creerDepenseDepuisFormulaire', methods: ['POST'])]
    public function creerDepenseDepuisFormulaire(Request $request): RedirectResponse
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        $this->verifierInputsFormulaire(['titre', 'montant', 'payeur', 'participants', 'idEvenement'],'accueil');

        $participants = $request->request->all()['participants'] ?? [];
        $localisationXY = $request->request->get('localisationXY');
        $idEvenement = $request->request->get('idEvenement');

        $this->serviceDepense->creerDepenseAvecParticiapants(
            $request->request->get('titre'),
            $request->request->get('montant'),
            $request->request->get('payeur'),
            $participants,
            $request->request->get('idEvenement'),
            $localisationXY
        );

        $codeEvenement = $this->serviceEvenement->recupererParId($idEvenement)->getCodeSecret();
        return $this->redirection("afficherEvenement", ["codeEvenement" => $codeEvenement]);

    }

    #[Route(path: '/depense/edition/{idDepense}', name: 'afficherFormulaireMiseAJourDepense', methods: ['GET'])]
    public  function afficherFormulaireMiseAJourDepense(int $idDepense): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        /* @var Depense $depense */
        $depense = $this->serviceDepense->recupererParIdSiEstParticipant($idDepense, $this->connexionUtilisateur->getIdUtilisateurConnecte());
        /* @var Evenement $evenement */
        $evenement = $depense->getEvenement();
        $participants = $depense->getParticipants();

        $participants = array_map(function ($participant) {
            return $participant->getLogin();
        }, $participants);

        $idEvenement = $evenement->getId();
        $membres = $this->serviceEvenement->recupererMembres($idEvenement);

        return $this->afficherTwig('depense/formulaireMiseAJourDepense.html.twig', [
            "pagetitle" => "Edition d'une dépense",
            "depense" => $depense,
            "membres" => $membres,
            "payeur" => $depense->getPayeur(),
            "participants" => $participants
        ]);
    }

    #[Route(path: '/depense/edition', name: 'mettreAJourDepense', methods: ['POST'])]
    public  function mettreAJourDepense(): RedirectResponse
    {
        ContexteRedirection::setRoute("afficherFormulaireMiseAJourDepense");
        $this->verifierConnexion("afficherFormulaireConnexion");
        $this->verifierInputsFormulaire(['idDepense', 'titre', 'montant', 'payeur', 'participants'], "accueil");
        $depense = $this->serviceDepense->recupererParIdSiEstParticipant($_REQUEST['idDepense'], $this->connexionUtilisateur->getIdUtilisateurConnecte());
        /** @var Depense $depenseNew */

        $idPayer = $this->serviceUtilisateur->recupererParLogin($_REQUEST['payeur'])->getId();

        $depenseNew = $this->serviceDepense->editerDepense($depense, $_REQUEST['titre'], $_REQUEST['montant'], $idPayer, $_REQUEST['participants']);
        $this->serviceDepense->mettreAJourDansBD($depenseNew, $depenseNew->getId());
        return self::redirection("afficherEvenement", ["codeEvenement" => $depenseNew->getEvenement()->getCodeSecret()]);
    }
}
