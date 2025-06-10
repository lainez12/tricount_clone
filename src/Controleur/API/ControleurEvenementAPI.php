<?php

namespace App\VeryBadSplit\Controleur\API;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use App\VeryBadSplit\Service\Exception\ServiceException;
use App\VeryBadSplit\Service\ServiceEvenementInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

class ControleurEvenementAPI extends ControleurGeneriqueAPI
{
    private ServiceEvenementInterface $serviceEvenement;
    
    public function __construct(
        Environment                   $twig,
        #[Autowire('@url_generator')] UrlGenerator                  $urlGenerator,
        ServiceEvenementInterface     $serviceDepenseInterface,
        #[Autowire('@connexionJWT')] ConnexionUtilisateurInterface $connexionUtilisateurJWT
    ) {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateurJWT);
        $this->serviceEvenement = $serviceDepenseInterface;
    }

    #[Route(path: '/api/evenements/{id}', name: 'evenementAPI', methods: ['GET'])]
    public function evenementAPI($id)
    {
        $evenement = $this->serviceEvenement->recupererParId($id);
        return new JsonResponse($evenement);
    }

    #[Route(path: '/api/evenements/creer', name: 'ajouterEvenementAPI', methods: ['POST'])]
    public function ajouterEvenemnetAPI(Request $request)
    {
        $this->verifierConnexion("/");
        $data = json_decode($request->getContent(), true);
        $data["idProprietaire"] = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        /** @var Evenement $evenement*/
        $evenement = $this->serviceEvenement->creerInstanceDataObject($data);
        $this->serviceEvenement->enregistrerDansBD($evenement);
        $evenementBD = $this->serviceEvenement->recupererEvenementParCodeSecret($evenement->getCodeSecret());
        $this->serviceEvenement->ajouterMembre($evenementBD->getId(), $this->connexionUtilisateur->getLoginUtilisateurConnecte(), $this->connexionUtilisateur->getIdUtilisateurConnecte());
        return new JsonResponse($evenement, 201);
    }

    #[Route(path: '/api/evenements/{id}', name: 'supprimerEvenementAPI', methods: ['DELETE'])]
    public function supprimerEvenementAPI($id)
    {
        $this->verifierConnexion("/");
        $this->serviceEvenement->supprimerParId($id);
        return new JsonResponse(['message' => 'Evenement supprimé avec succès'], 200);
    }

    #[Route(path: '/api/evenements/list/proprietaire', name: 'listeEvenementsProprietaireAPI', methods: ['GET'])]
    public function listeEvenementsProprietaireAPI()
    {
        $idProprietaire = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        $evenements = $this->serviceEvenement->recupererParProprietaire($idProprietaire);
        return new JsonResponse($evenements);
    }

    #[Route(path: '/api/evenements/{idEvenement}/membre/{login}', name: 'ajouterMembreEvenementAPI', methods: ['POST'])]
    public function ajouterMembreEvenementAPI(int $idEvenement, string $login)
    {
        $this->verifierConnexion("/");
        $this->serviceEvenement->ajouterMembre($idEvenement, $login);
        return new JsonResponse(['message' => 'Utilisateur ajouté à l\'événement avec succès'], Response::HTTP_CREATED);
    }

    #[Route(path: '/api/evenements/{idEvenement}/membres', name: 'listeMembreAPI', methods: ['GET'])]
    public function listeMembreAPI($idEvenement): JsonResponse
    {
        $membres = $this->serviceEvenement->recupererMembres($idEvenement);
        return new JsonResponse($membres);
    }

    #[Route(path: '/api/evenements/titre/{id}', name: 'changerNomEvenementAPI', methods: ['PUT'])]
    public function changerNomEvenementAPI(Request $request, $id)
    {
        $this->verifierConnexion("/");
        $data = json_decode($request->getContent(), true);
        /** @var Evenement $evenement*/
        $evenement = $this->serviceEvenement->recupererParId($id);
        $evenement->setTitre($data['titre']);
        $this->serviceEvenement->mettreAJourDansBD($evenement, $id);
        return new JsonResponse(['message' => 'Nom de l\'événement mis à jour avec succès'], 200);
    }

    #[Route(path: '/api/evenements/{idEvenement}/membre/{login}', name: 'retirerMembreEvenementAPI', methods: ['DELETE'])]
    public function retirerMembreEvenementAPI(int $idEvenement, string $login)
    {
        $this->verifierConnexion("/");
        $this->serviceEvenement->retirerUtilisateurEvenement($idEvenement, $login);
        return new JsonResponse(['message' => 'Utilisateur retiré de l\'événement avec succès'], Response::HTTP_OK);
    }

    #[Route(path: '/api/evenements/{idEvenement}/quitter/', name: 'quitterEvenementAPI', methods: ['DELETE'])]
    public function quitterEvenementAPI(int $idEvenement): JsonResponse
    {
        $this->verifierConnexion("/");
        $login = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        $this->serviceEvenement->retirerUtilisateurEvenement($idEvenement, $login);
        return new JsonResponse(['message' => 'Vous avez quitté l\'événement avec succès'], Response::HTTP_OK);
    }

    #[Route(path: '/api/evenements', name: 'listeEvenemnetsAPI',  methods: ['GET'])]
    public function listeEvenemnetsAPI(): JsonResponse
    {
        $idProprietaire = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        $evenements = $this->serviceEvenement->recupererEvenementsUtilisateur($idProprietaire);
        return new JsonResponse($evenements);
    }

    #[Route(path: '/api/evenements/{idEvenement}/depenses', name: 'listeDepensesEvenementAPI', methods: ['GET'])]
    public function listeDepensesEvenementAPI(int $idEvenement): JsonResponse
    {
        $depenses = $this->serviceEvenement->recupererDepenses($idEvenement);
        return new JsonResponse($depenses);
    }

    #[Route(path: '/api/evenements/{idEvenement}/proprietaire', name: 'jeSuisProprietaire', methods: ['GET'])]
    public function jeSuisProprietaire(int $idEvenement) : JsonResponse
    {
        /** @var Evenement $evenement*/
        $evenement = $this->serviceEvenement->recupererParId($idEvenement);
        $proprietaire = $evenement->getProprietaire();
        if ($proprietaire->getId() == $this->connexionUtilisateur->getIdUtilisateurConnecte()) {
            return new JsonResponse(true);
        } else {
            return new JsonResponse(false);
        }
    }

    #[Route(path: '/api/evenements/no/membres/{idEvenement}', name: 'listeNoMembres', methods: ['GET'])]
    public function listeNoMembres(int $idEvenement): JsonResponse
    {
        /** @var Utilisateur[] $utilisateurs*/
        $utilisateurs = $this->serviceEvenement->recupererNoMembres($idEvenement);
        return new JsonResponse($utilisateurs);
    }

    #[Route(path: '/api/evenements/{id}/no/membre/chercher/{text}', name: 'chercherNonMembreNomPrenomLogin', methods: ['GET'])]
    public function chercherNonMembreNomPrenomLogin(int $id,string $text)
    {
        $utilisateurs = $this->serviceEvenement->recupererNonMembresLikeNomPrenomLogin($id,$text);
        return new JsonResponse($utilisateurs);
    }

}