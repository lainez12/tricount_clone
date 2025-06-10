<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ContexteRedirection;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Service\ServiceEvenementInterface;
use App\VeryBadSplit\Service\ServiceUtilisateurInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurEvenement extends ControleurGenerique
{
    
    public function __construct(Environment $twig, #[Autowire('@url_generator')] UrlGenerator $urlGenerator, #[Autowire('@connexion_utilisateur')] ConnexionUtilisateurInterface $connexionUtilisateur, private ServiceEvenementInterface $serviceEvenement, private ServiceUtilisateurInterface $serviceUtilisateur)
    {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateur);
    }
    #[Route(path: '/evenement/{codeEvenement}', name: 'afficherEvenement', methods: ['GET'])]
    public  function afficherEvenement(string $codeEvenement): Response
    {
        ContexteRedirection::setRoute('afficherListeMesEvenements');
        /* @var Evenement $evenement */
        $evenement = $this->serviceEvenement->recupererEvenementParCodeSecret($codeEvenement);
        return self::afficherTwig('evenement/evenement.html.twig', [
            "pagetitle" => $evenement->getTitre(),
            "evenement" => $evenement,
            "loginUtilisateurConnecte" => $this->connexionUtilisateur->getLoginUtilisateurConnecte(),
        ]);
    }

    #[Route(path: '/evenements', name: 'afficherListeMesEvenements', methods: ['GET'])]
    public  function afficherListeMesEvenements(): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute('accueil');
        $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        return self::afficherTwig('evenement/listeEvenementsUtilisateur.html.twig', [
            "pagetitle" => "Liste des événements de $idUtilisateurConnecte",
            "loginUtilisateur" => $idUtilisateurConnecte
        ]);
    }

    #[Route(path: '/evenement/creation', name: 'afficherFormulaireCreationEvenement', methods: ['GET'])]
    public  function afficherFormulaireCreationEvenement(): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        return self::afficherTwig('evenement/formulaireCreationEvenement.html.twig', [
            "pagetitle" => "Ajout d'un événement",
        ]);
    }

    #[Route(path: '/evenement/edition/{idEvenement}', name: 'afficherFormulaireMiseAJourEvenement', methods: ['GET'])]
    public  function afficherFormulaireMiseAJourEvenement(int $idEvenement): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute('accueil');
        $evenement = $this->serviceEvenement->recupererSiEstMembre($idEvenement,$this->connexionUtilisateur->getIdUtilisateurConnecte());

        return self::afficherTwig('evenement/formulaireMiseAJourEvenement.html.twig', [
            "pagetitle" => "Modification d'un événement",
            "evenement" => $evenement
        ]);
    }

    #[Route(path: '/evenement/{idEvenement}/membre/ajouter', name: 'afficherFormulaireAjoutMembre', methods: ['GET'])]
    public  function afficherFormulaireAjoutMembre(int $idEvenement): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute('accueil');
        $evenement = $this->serviceEvenement->recupererSiEstProprietaire($idEvenement,$this->connexionUtilisateur->getIdUtilisateurConnecte());

        return self::afficherTwig('evenement/formulaireAjoutMembreEvenement.html.twig', [
            "pagetitle" => "Ajout d'un membre",
            "evenement" => $evenement,
            "utilisateurs" => $evenement->getMembres()
        ]);
    }

    #[Route(path: '/evenement/{idEvenement}/quitter', name: 'quitterEvenement', methods: ['GET'])]
    public  function quitterEvenement(int $idEvenement): RedirectResponse
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute('accueil');
        $this->serviceEvenement->retirerUtilisateurEvenement($idEvenement,$this->connexionUtilisateur->getLoginUtilisateurConnecte());
        return self::redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/evenement/{idEvenement}/supprimer', name: 'supprimerEvenement', methods: ['GET'])]
    public  function supprimerEvenement(int $idEvenement): RedirectResponse
    {
        $this->verifierConnexion("afficherFormulaireConnexion");
        ContexteRedirection::setRoute('accueil');
        $this->serviceEvenement->supprimerParId($idEvenement);
        return self::redirection("afficherListeMesEvenements");
    }
}