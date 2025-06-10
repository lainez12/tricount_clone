<?php

namespace App\VeryBadSplit\Controleur\API;

use App\VeryBadSplit\Lib\ConnexionUtilisateurInterface;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Service\ServiceDepenseInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Twig\Environment;

class ControleurDepenseAPI extends ControleurGeneriqueAPI
{
    private const string PATH_API = "/api/depense";
    private ServiceDepenseInterface $serviceDepense;
    public function __construct(
        Environment                   $twig,
        #[Autowire('@url_generator')] UrlGenerator                  $urlGenerator,
        ServiceDepenseInterface       $serviceDepenseInterface,
        #[Autowire('@connexionJWT')] ConnexionUtilisateurInterface $connexionUtilisateurJWT
    ) {
        parent::__construct($twig, $urlGenerator, $connexionUtilisateurJWT);
        $this->serviceDepense = $serviceDepenseInterface;
    }

    #[Route(path: "/api/depenses/{id}", name: 'depensesAPI', methods: ['GET'])]
    public function depensesAPI($id) : Response
    {
        $depense = $this->serviceDepense->recupererParId($id);
        return new JsonResponse($depense);
    }

    #[Route(path: "/api/depenses/evenement/{id}", name: 'depensesDunEvenementAPI', methods: ['GET'])]
    public function depensesDunEvenement($id) : Response
    {
        $depenses = $this->serviceDepense->recupererDepensesPartirDunEvenement($id);
        return new JsonResponse($depenses);
    }

    #[Route(path: '/api/depenses/', name: 'ajouterDepenseAPI', methods: ['POST'])]
    public function ajouterDepensetAPI(Request $request)
    {
        $this->verifierConnexion("/");
        $data = json_decode($request->getContent(), true);
        $data["idPayeur"] = $this->connexionUtilisateur->getIdUtilisateurConnecte();
        $depense = $this->serviceDepense->creerInstanceDataObject($data);
        $this->serviceDepense->enregistrerDansBD($depense);
        return new JsonResponse($depense, 201);
    }

    #[Route(path: "/api/depenses/{id}/participants", name: 'ParticipantsDepenseAPI', methods: ['GET'])]
    public function ParticipantsDepenseAPI(int $id) : Response
    {
        $participants = $this->serviceDepense->recupererParticipants($id);
        return new JsonResponse($participants);
    }

    #[Route(path: "/api/depenses/{idDepense}/participant/{login}", name: 'ajouterParticipantDepenseAPI', methods: ['POST'])]
    public function ajouterParticipantDepenseAPI($idDepense, string $login) : Response
    {
        $this->verifierConnexion("/");
        $this->serviceDepense->ajouterParticipants($idDepense, $login);
        return new JsonResponse(['message' => 'Le participant a été ajouté']);
    }

    #[Route(path: '/api/depenses/{id}/titre/{titre}', name: 'changerNomDepenseAPI', methods: ['PUT'])]
    public function changerNomDepensetAPI($id, $titre)
    {
        $this->verifierConnexion("/");
        /** @var Depense $depense*/
        $depense = $this->serviceDepense->recupererParId($id);
        $depense->setTitre($titre);
        $this->serviceDepense->mettreAJourDansBD($depense, $id);
        return new JsonResponse(['message' => 'Nom de la depense mis à jour avec succès'], 200);
    }

    #[Route(path: '/api/depenses/{id}/payeur/{login}', name: 'changerPayeurDepenseAPI', methods: ['PUT'])]
    public function changerPayeurDepenseAPI(int $id, string $login)
    {
        $this->verifierConnexion("/");
        $this->serviceDepense->changerPayeur($id, $login);
        return new JsonResponse(['message' => 'Le payeur de la depense mis à jour avec succès'], 200);
    }

    #[Route(path: '/api/depenses/{id}', name: 'supprimerDepenseAPI', methods: ['DELETE'])]
    public function supprimerDepenseAPI(int $id) : Response
    {
        $this->verifierConnexion("/");
        $this->serviceDepense->supprimerParId($id);
        return new JsonResponse(['message' => 'La dépense a été supprimée'], 204);
    }

    #[Route(path: '/api/depenses/{id}/titre/{titre}', name: 'changerNomDepenseAPI', methods: ['PUT'])]
    public function changerNomDepenseAPI(int $id, string $titre) : JsonResponse
    {
        $this->verifierConnexion("/");
        $this->serviceDepense->modifierTitreDepense($id, $titre);
        return new JsonResponse(['message' => 'Le titre a été changé'], 204);
    }


    #[Route(path: '/api/depenses/{id}/montant/{montant}', name: 'changerMontant', methods: ['PUT'])]
    public function changerMontant(int $id, float $montant) : Response
    {
        $this->verifierConnexion("/");
        $this->serviceDepense->modifierMontantDepense($id,$montant);
        return new JsonResponse(['message' => 'Le montant a été changé'], 204);
    }
}