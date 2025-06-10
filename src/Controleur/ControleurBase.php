<?php

namespace App\VeryBadSplit\Controleur;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurBase extends ControleurGenerique
{
    public function __construct(Environment $twig, #[Autowire('@url_generator')] UrlGenerator $urlGenerator, #[Autowire('@connexion_utilisateur')] ConnexionUtilisateurInterface $connexionUtilisateur){
        parent::__construct($twig,$urlGenerator,$connexionUtilisateur);
    }
    #[Route(path: '/', name:'accueil', methods:["GET"])]
    public function accueil(): Response
    {
        return self::afficherTwig('base/accueil.html.twig', [
            "pagetitle" => "Accueil",
        ]);
    }
}