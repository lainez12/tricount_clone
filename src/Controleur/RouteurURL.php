<?php
namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\AttributeRouteControllerLoader;
use App\VeryBadSplit\Lib\MessageFlash;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Exception\NoConfigurationException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\HttpFoundation\Response;
use Twig\TwigFunction;

class RouteurURL
{
    public static function traiterRequete(Request $requete = null): Response
    {
        $conteneur = new ContainerBuilder();
        $conteneur->setParameter('project_root', __DIR__.'/../..');
        $loader = new YamlFileLoader($conteneur, new FileLocator(__DIR__."/../Configuration"));

        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);
        $conteneur->set('routes', $routes);
        $contexteRequete = (new RequestContext())->fromRequest($requete);
        $conteneur->set('request_context', $contexteRequete);
        $loader->load("conteneur.yml");
        $conteneur->compile();
        $generateurUrl = $conteneur->get("url_generator");
        /** @var UrlHelper $assistantUrl */
        $assistantUrl = $conteneur->get("url_helper");
        $twig = $conteneur->get('Twig\Environment');
        $callableFunctionDunOjebt = function ($name, $parameters = []) use ($generateurUrl) {
            return $generateurUrl->generate($name, $parameters);
        };
        $twigFunction = new TwigFunction("route", $callableFunctionDunOjebt);
        $twig->addFunction($twigFunction);
        $twigFunction = new TwigFunction("asset",$assistantUrl->getAbsoluteUrl(...));
        $twig->addFunction($twigFunction);
        $connexionUtilisateur = $conteneur->get("connexion_utilisateur");
        $twig->addGlobal('idUtilisateurConnecte', $connexionUtilisateur->getLoginUtilisateurConnecte());
        $twig->addGlobal('messagesFlash', new MessageFlash());
        try {
            $associateurUrl = new UrlMatcher($routes, $contexteRequete);
            $donneesRoute = $associateurUrl->match($requete->getPathInfo());
            $requete->attributes->add($donneesRoute);
            $resolveurDeControleur = new ContainerControllerResolver($conteneur);
            $controleur = $resolveurDeControleur->getController($requete);
            $resolveurDArguments = new ArgumentResolver();
            $arguments = $resolveurDArguments->getArguments($requete, $controleur);
            $response = call_user_func_array($controleur, $arguments);
            
        } catch (NoConfigurationException $exception) {
            $response = $conteneur->get("App\VeryBadSplit\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (MethodNotAllowedException $exception) {
            $response = $conteneur->get("App\VeryBadSplit\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage(), Response::HTTP_METHOD_NOT_ALLOWED);
        } catch (ResourceNotFoundException $exception) {
            $response = $conteneur->get("App\VeryBadSplit\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage(), 404);
        } catch (\Exception $exception) {
            $response = $conteneur->get("App\VeryBadSplit\Controleur\ControleurGenerique")->afficherErreur($exception->getMessage()) ;
        }
        return $response;
    }
}