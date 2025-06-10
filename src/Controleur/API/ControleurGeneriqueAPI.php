<?php

namespace App\VeryBadSplit\Controleur\API;

use App\VeryBadSplit\Controleur\ControleurGenerique;
use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurGeneriqueAPI extends ControleurGenerique
{
    public function __construct(Environment $twig, #[Autowire('@url_generator')] UrlGenerator $urlGenerator, #[Autowire('@connexionJWT')] ConnexionUtilisateurInterface $connexionUtilisateurJWT)
    {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateurJWT);
    }

    public function envoyer(mixed $data, bool $verifierConnexio = true): Response
    {
        if ($verifierConnexio) {
            if (!$this->connexionUtilisateur->estConnecte()) {
                return new JsonResponse(['error' => "sans authetifications"], Response::HTTP_FORBIDDEN);
            }
        }
        return new JsonResponse($data);
    }
}