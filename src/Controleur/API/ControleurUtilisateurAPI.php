<?php

namespace App\VeryBadSplit\Controleur\API;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\ServiceUtilisateurInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurUtilisateurAPI extends ControleurGeneriqueAPI
{
    private ServiceUtilisateurInterface $serviceUtilisateur;

    public function __construct
    (
        Environment $twig,
        #[Autowire('@url_generator')] UrlGenerator $urlGenerator,
        ServiceUtilisateurInterface $serviceUtilisateur,
        #[Autowire('@connexionJWT')] ConnexionUtilisateurInterface $connexionUtilisateurJWT
    )
    {
        parent::__construct($twig,$urlGenerator,$connexionUtilisateurJWT);
        $this->serviceUtilisateur = $serviceUtilisateur;
    }



    #[Route(path: '/api/auth', name: 'auth', methods: ['POST'])]
    public function connecter(Request $request): Response
    {
        try {
            $this->verifierConnexion("/",false);
            $jsonObject = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
            $login = $jsonObject->login;
            $password = $jsonObject->password;
        } catch (\JsonException $exception) {
            return new JsonResponse(
                ["error" => "Corps de la requête mal formé"],
                Response::HTTP_BAD_REQUEST
            );
        }
        $utilisateurIdLoginArray = $this->serviceUtilisateur->verifierIdentifiantUtilisateur($login, $password);
        $this->connexionUtilisateur->connecter($utilisateurIdLoginArray['id'], $utilisateurIdLoginArray['login']);
        return new JsonResponse();
    }
    #[Route(path: '/api/utilisateurs/{login}', name: 'chercherUtilisateurParLogin', methods: ['GET'])]
    public function chercherUtilisateurParLogin(string $login) : Response
    {
        $utilisateur = $this->serviceUtilisateur->recupererParLogin($login);
       return new JsonResponse($utilisateur);
    }
    #[Route(path: '/api/utilisateurs/chercher/{text}', name: 'chercherNomPrenomLogin', methods: ['GET'])]
    public function chercherParNomPrenomLogin(string $text) : Response
    {
        $utilisateurs = $this->serviceUtilisateur->recupererParNomOuPrenomOuLogin($text);
        return new JsonResponse($utilisateurs);
    }
    #[Route(path: '/api/utilisateurs/email/{email}', name: 'chercherUtilisateurParEmail', methods: ['GET'])]
    public function chercherUtilisateurParEmail(string $email) : Response
    {
        $utilisateurs = $this->serviceUtilisateur->recupererParEmail($email);
        return new JsonResponse($utilisateurs);
    }
    #[Route(path: '/api/utilisateur/login', name: 'recupererLoginConnecte', methods: ['GET'])]
    public function recupererLoginConnecte(): Response
    {
        $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        return new JsonResponse(["login" => $login], Response::HTTP_OK);
    }
}