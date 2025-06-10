<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Configuration\ConfigurationSite;
use App\VeryBadSplit\Lib\GestionnaireErreurs;
use App\VeryBadSplit\Lib\MessageFlash;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Twig\Environment;
use Twig\TwigFunction;

class RouteurURL2
{
    public static function traiterRequete(Request $requete): Response
    {
        // 1. Configuration du conteneur avec le chargement des routes
        $conteneur = ConfigurationSite::configurerContainerAvecRoutes($requete);

        // 2. Détection du type de requête (API ou vue Web)
        if (!self::estRequeteAPI($requete)) {
            // Configuration de Twig uniquement pour les requêtes web
            self::configurerTwig($conteneur);
        }

        // 3. Traitement de la requête avec gestion d'erreurs
        return self::traiterRequeteAvecGestionErreurs($requete, $conteneur);
    }
    private static function estRequeteAPI(Request $requete): bool
    {
        $pathInfo = $requete->getPathInfo();
        if (str_contains($pathInfo, '/api/')) {
            return true;
        }
        return false;
    }
    private static function configurerTwig(ContainerBuilder $conteneur): void
    {
        $twig = $conteneur->get('Twig\Environment');

        // Ajout des fonctions Twig personnalisées
        self::ajouterFonctionsTwig($twig, $conteneur);

        // Ajout des variables globales
        self::ajouterVariablesGlobalesTwig($twig, $conteneur);
    }
    private static function ajouterFonctionsTwig(Environment $twig, ContainerBuilder $conteneur): void
    {
        // Fonction 'route' pour générer les URLs
        $generateurUrl = $conteneur->get("url_generator");
        $callableFunctionRoute = function ($name, $parameters = []) use ($generateurUrl) {
            return $generateurUrl->generate($name, $parameters);
        };
        $twig->addFunction(new TwigFunction("route", $callableFunctionRoute));

        // Fonction 'asset' pour les ressources statiques
        $assistantUrl = $conteneur->get("url_helper");
        $twig->addFunction(new TwigFunction("asset", $assistantUrl->getAbsoluteUrl(...)));
    }
    private static function ajouterVariablesGlobalesTwig(\Twig\Environment $twig, ContainerBuilder $conteneur): void
    {
        $connexionUtilisateur = $conteneur->get("connexion_utilisateur");
        $twig->addGlobal('idUtilisateurConnecte', $connexionUtilisateur->getLoginUtilisateurConnecte());
        $twig->addGlobal('messagesFlash', new MessageFlash());
    }
    private static function traiterRequeteAvecGestionErreurs(Request $requete, ContainerBuilder $conteneur): Response
    {
        try {
            $routes = $conteneur->get('routes');
            $contexteRequete = $conteneur->get('request_context');
            $resolveurDeControleur = new ContainerControllerResolver($conteneur);
            return self::executerRequete($requete, $routes, $contexteRequete, $resolveurDeControleur);
        } catch (\Exception $exception) {
            $controleurGenerique = $conteneur->get('App\VeryBadSplit\Controleur\ControleurGenerique');
            return GestionnaireErreurs::gererException($exception, $controleurGenerique, self::estRequeteAPI($requete));
        }
    }

    private static function executerRequete(Request $requete, $routes, $contexteRequete, ContainerControllerResolver $resolveurDeControleur): Response
    {
        $associateurUrl = new UrlMatcher($routes, $contexteRequete);
        $donneesRoute = $associateurUrl->match($requete->getPathInfo());
        $requete->attributes->add($donneesRoute);

        $controleur = $resolveurDeControleur->getController($requete);
        $resolveurDArguments = new ArgumentResolver();
        $arguments = $resolveurDArguments->getArguments($requete, $controleur);
        return call_user_func_array($controleur, $arguments);
    }
}