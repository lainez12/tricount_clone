<?php

namespace App\VeryBadSplit\Configuration;

use App\VeryBadSplit\Lib\AttributeRouteControllerLoader;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\Routing\RequestContext;

class ConfigurationSite {

    private const PROJECT_ROOT  = __DIR__ . '/../..';
    static public function getDureeExpirationSession() : int {
        return 36000;
    }

    public static function configurerContainerAvecRoutes(Request $requete): ContainerBuilder
    {
        // 1. Configuration du conteneur DI
        $conteneur = self::configurerConteneur();

        // 2. Configuration des routes
        self::configurerRoutes($conteneur, $requete);
        $conteneur->compile();
        return $conteneur;
    }

    private static function configurerConteneur(): ContainerBuilder
    {
        $conteneur = new ContainerBuilder();

        $conteneur->setParameter('project_root', self::PROJECT_ROOT);

        $loader = new YamlFileLoader(
            $conteneur,
            new FileLocator(__DIR__)
        );
        $loader->load("conteneur.yml");

        return $conteneur;
    }

    private static function configurerRoutes(ContainerBuilder $conteneur, Request $requete): void
    {
        // Chargement des routes depuis les attributs
        $routes = self::chargerRoutesDepuisAttributs();
        $conteneur->set('routes', $routes);

        // Configuration du contexte de requête
        $contexteRequete = (new RequestContext())->fromRequest($requete);
        $conteneur->set('request_context', $contexteRequete);
    }

    private static function chargerRoutesDepuisAttributs()
    {
        $fileLocator = new FileLocator(__DIR__ . "/../Controleur");
        $attrClassLoader = new AttributeRouteControllerLoader();
        $attributeDirectoryLoader = new AttributeDirectoryLoader($fileLocator, $attrClassLoader);

        return $attributeDirectoryLoader->load(__DIR__ . "/../Controleur");
    }
}