<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ContexteRedirection;
use App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\HTTP\Cookie;
use App\VeryBadSplit\Service\ServiceUtilisateurInterface;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Exception;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurUtilisateur extends ControleurGenerique
{
    public function __construct(
        Environment $twig,
        #[Autowire('@url_generator')] UrlGenerator $urlGenerator,
        private ServiceUtilisateurInterface $serviceUtilisateur,
        #[Autowire('@connexion_utilisateur')] ConnexionUtilisateurInterface $connexionUtilisateur,
        #[Autowire('@connexionJWT')] private ConnexionUtilisateurInterface $connexionUtilisateurJWT)
    {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateur);
    }

    #[Route(path: '/inscription', name: 'afficherFormulaireCreation', methods: ['GET'])]
    public function afficherFormulaireCreation(): Response
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);

        return $this->afficherTwig('utilisateur/formulaireCreation.html.twig', [
            "pagetitle" => "Création d'un utilisateur",
        ]);
    }

    #[Route(path: '/inscription', name: 'creerDepuisFormulaire', methods: ['POST'])]
    public function creerDepuisFormulaire(): RedirectResponse|Response
    {
        ContexteRedirection::setRoute("creerDepuisFormulaire");
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->verifierInputsFormulaire(["login", "prenom", "nom", "mdp", "mdp2", "email"], "afficherFormulaireCreation");

        $this->serviceUtilisateur->verificationInscriptionUtilisateur(
            nom: $_REQUEST["nom"],
            prenom: $_REQUEST["prenom"],
            login: $_REQUEST["login"],
            mdp: $_REQUEST["mdp"],
            mdp2: $_REQUEST["mdp2"],
            email: $_REQUEST["email"]
        );
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return $this->redirection("afficherFormulaireVerificationCode",["login" => $_REQUEST["login"]]);
    }

    #[Route(path: '/utilisateur/profil', name: 'afficherDetail', methods: ['GET'])]
    public function afficherDetail(): Response
    {
        $this->verifierConnexion("afficherFormulaireConnexion");

        $id = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        $utilisateur = $this->serviceUtilisateur->recupererParId($id);

        return $this->afficherTwig('utilisateur/update.html.twig', [
            "pagetitle" => "Mise à jour du profil",
            "utilisateur" => $utilisateur,
        ]);
    }

    #[Route(path: '/utilisateur/mettreAJour', name: 'mettreAJour', methods: ['POST'])]
    public function mettreAJour(): Response
    {
        ContexteRedirection::setRoute("afficherDetail");
        $this->verifierConnexion("afficherFormulaireConnexion");
        $this->verifierInputsFormulaire(["mdpActuel", "email", "prenom", "nom"], "afficherDetail");

        $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();

        $this->serviceUtilisateur->mettreAJourProfilUtilisateur(
            idUtilisateur: $idUtilisateurConnecte,
            mdpActuel: $_REQUEST['mdpActuel'],
            nouvelEmail: $_REQUEST['email'],
            nouveauPrenom: $_REQUEST['prenom'],
            nouveauNom: $_REQUEST['nom'],
            nouveauMdp: $_REQUEST['mdp'] ?? null,
            nouveauMdp2: $_REQUEST['mdp2'] ?? null
        );

        MessageFlash::ajouter("success", "Votre profil a été mis à jour avec succès.");
        return $this->redirection("afficherDetail");
    }

    #[Route(path: '/utilisateur/supprimer', name: 'supprimerCompte', methods: ['GET'])]
    public function supprimerCompte(): Response
    {
            ContexteRedirection::setRoute("supprimerCompte");
            $this->verifierConnexion("afficherFormulaireConnexion");

            $idUtilisateurConnecte = $this->connexionUtilisateur->getIdUtilisateurConnecte();

            $this->serviceUtilisateur->supprimerParId($idUtilisateurConnecte);
            $this->connexionUtilisateur->deconnecter();
            MessageFlash::ajouter("success", "Votre compte a été supprimé avec succès.");
            return $this->redirection("accueil");
    }

    #[Route(path: '/connexion', name: 'afficherFormulaireConnexion', methods: ['GET'])]
    public function afficherFormulaireConnexion(): Response
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);

        return $this->afficherTwig('utilisateur/formulaireConnexion.html.twig', [
            "pagetitle" => "Formulaire de connexion",
            "login" => Cookie::lire("login"),
        ]);
    }

    #[Route(path: '/connexion', name: 'connecter', methods: ['POST'])]
    public function connecter(): Response
    {
        ContexteRedirection::setRoute("afficherFormulaireConnexion");
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->verifierInputsFormulaire(["login", "mdp"], "afficherFormulaireConnexion");

        $tableu = $this->serviceUtilisateur->verifierIdentifiantUtilisateur($_REQUEST["login"], $_REQUEST['mdp']);
        $this->connexionUtilisateur->connecter($tableu['id'], $tableu['login']);
        $this->connexionUtilisateurJWT->connecter($tableu['id'], $tableu['login']);
        return $this->redirection("afficherListeMesEvenements");
    }

    #[Route(path: '/deconnexion', name: 'deconnecter', methods: ['GET'])]
    public function deconnecter(): RedirectResponse
    {
        $this->verifierConnexion("accueil");
        $this->connexionUtilisateur->deconnecter();
        return $this->redirection("accueil");
    }

    #[Route(path: '/recuperation', name: 'afficherFormulaireRecuperationCompte', methods: ['GET'])]
    public function afficherFormulaireRecuperationCompte(): Response
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);

        return $this->afficherTwig('utilisateur/formulaireRecuperationCompte.html.twig', [
            "pagetitle" => "Récupérer mon compte",
        ]);
    }

    #[Route(path: '/recuperation', name: 'demanderReinitialisationCompte', methods: ['POST'])]
    public  function demanderReinitialisationCompte(): RedirectResponse
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->verifierInputsFormulaire(["email"], "afficherFormulaireRecuperationCompte");
        ContexteRedirection::setRoute("afficherFormulaireRecuperationCompte");
        $context = $this->urlGenerator->getContext();
        $this->serviceUtilisateur->genererEtEnvoyerCodeRéinitialisation($_REQUEST['email'],$context);
        MessageFlash::ajouter("success", "Si l'adresse e-mail existe, un lien de réinitialisation a été envoyé.");
        return self::redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/reinitialisation-mdp/{login}/{token}', name: 'afficherFormulaireReinitialisationMdp', methods: ['GET'])]
    public function afficherFormulaireReinitialisationMdp(string $login, string $token): Response
    {
        ContexteRedirection::setRoute("Le lien de réinitialisation est invalide ou a expiré.");
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->serviceUtilisateur->verifierTokenRenitialisationMDP($login,$token);
        return self::afficherTwig('utilisateur/formulaireNouveauMdp.html.twig', [
            "pagetitle" => "Nouveau mot de passe",
            "login" => $login,
            "token" => $token
        ]);
    }

    #[Route(path: '/reinitialisation-mdp', name: 'reinitialiserMdp', methods: ['POST'])]
    public function reinitialiserMdp(): RedirectResponse
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->verifierInputsFormulaire(["login", "token", "mdp", "mdp2"], "afficherFormulaireConnexion");
        ContexteRedirection::setRoute("afficherFormulaireReinitialisationMdp", ['login' => $_REQUEST['login'], 'token' => $_REQUEST['token']]);
        $login = $_REQUEST['login'];
        $token = $_REQUEST['token'];
        $nouveauMdp = $_REQUEST['mdp'];
        $nouveauMdp2 = $_REQUEST['mdp2'];

        $this->serviceUtilisateur->reinitialiserMdp($login, $token, $nouveauMdp, $nouveauMdp2);
        MessageFlash::ajouter("success", "Votre mot de passe a été réinitialisé avec succès ! Vous pouvez maintenant vous connecter.");
        return self::redirection("afficherFormulaireConnexion");
    }

    #[Route(path: '/verification-compte/{login}', name: 'afficherFormulaireVerificationCode', methods: ['GET'])]
    public function afficherFormulaireVerificationCode(string $login): Response
    {
        ContexteRedirection::setRoute('afficherFormulaireConnexion');
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->serviceUtilisateur->recupererParLogin($login, true);
        return self::afficherTwig('utilisateur/formulaireVerificationCode.html.twig', [
            "pagetitle" => "Vérification du compte",
            "login" => $login
        ]);
    }

    #[Route(path: '/verification-compte', name: 'verifierCode', methods: ['POST'])]
    public function verifierCode(): RedirectResponse
    {
        $this->verifierConnexion("afficherListeMesEvenements", false);
        $this->verifierInputsFormulaire(["login", "codeSecret"], "afficherFormulaireVerificationCode");
        ContexteRedirection::setRoute("afficherFormulaireVerificationCode", ['login' => $_REQUEST['login']]);
        $login = $_REQUEST['login'];
        $codeSecret = $_REQUEST['codeSecret'];
        $this->serviceUtilisateur->validerCodeSecret($login, $codeSecret);
        MessageFlash::ajouter("success", "Votre compte a été activé avec succès ! Vous pouvez maintenant vous connecter.");
        return self::redirection("afficherFormulaireConnexion");
    }
}