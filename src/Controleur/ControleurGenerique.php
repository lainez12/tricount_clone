<?php

namespace App\VeryBadSplit\Controleur;


use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Lib\ContexteRedirection;
use App\VeryBadSplit\Lib\MessageFlash;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurGenerique
{
    public function __construct(private Environment $twig, #[Autowire('@url_generator')] protected UrlGenerator $urlGenerator, #[Autowire('@connexion_utilisateur')] protected ConnexionUtilisateurInterface $connexionUtilisateur){}

    protected function afficherTwig(string $cheminVue, array $parametres = []): Response
    {
        
        return new Response($this->twig->render($cheminVue, $parametres));
    }

    public function redirection(string $nomRoute, array $parametres = []): RedirectResponse
    {
        $routerURL = rawurlencode($nomRoute);
        foreach ($parametres as $t) {
            $t = rawurlencode($t);
        }
        $url = $this->urlGenerator->generate($routerURL, $parametres);

        return new RedirectResponse($url);
    }

    public function afficherErreur($messageErreur = "", $statusCode = 500): Response
    {
        $contenu = $this->twig->render('erreur.html.twig', [
            "pagetitle" => "Problème",
            "messageErreur" => $messageErreur
        ]);

        $reponse = new Response($contenu, $statusCode);

        return $reponse;
    }

    public function issetAndNotNull(array $requestParams): bool
    {
        foreach ($requestParams as $param) {
            if (!(isset($_REQUEST[$param]) && $_REQUEST[$param] != null)) {
                return false;
            }
        }
        return true;
    }

    public function verifierInputsFormulaire(array $requestParams, string $routeRedirection)
    {
        if (!$this->issetAndNotNull($requestParams)) {
            ContexteRedirection::setRoute($routeRedirection);
            throw new \Exception("Le formulaire n'est pas valide");
        }
    }

    public function verifierConnexion(string $routeRedirection, bool $doitEtreConnecter = true)
    {
        if ($this->connexionUtilisateur->estConnecte())
        {
            if (!$doitEtreConnecter){
               ContexteRedirection::setRoute($routeRedirection);
               throw new \Exception("Utilisateur est déjà connecté.", Response::HTTP_FORBIDDEN);
            }
        } else {
            if ($doitEtreConnecter){
                ContexteRedirection::setRoute($routeRedirection);
                throw new \Exception("Utilisateur n'est pas connecté", Response::HTTP_FORBIDDEN);
            }
        }
    }
}
