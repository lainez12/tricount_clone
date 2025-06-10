<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Mapper\MapperInterface;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class UtilisateurRepository extends EntityRepository implements UtilisateurRepositoryInterface
{

    public function __construct(QueryBuilder $queryBuilder, #[Autowire('@utilisateur_mapper')] MapperInterface $mapper)
    {
        parent::__construct($queryBuilder, $mapper);
    }

    public function recupererParLogin($login) : ?Utilisateur {
        /** @var Utilisateur $u */
        $u = $this->recupererUnParAttribut("loginUtilisateur",$login);
        if (empty($u))
            throw new RepositoryException("Mauvais login", 400, TypeMessageFlash::DANGER->value);
        return $u;
    }

    /**
     * @return Utilisateur[]
     */
    public function recupererParEmail($email) : array {
        return $this->recupererTousParAttribut("emailUtilisateur",$email);
    }

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        return $this->recupererTousOrdonnesPar(["prenomUtilisateur","nomUtilisateur"]);
    }

    public function recupererParNomOuPrenomLike(string $text, ?EntityRepository $repository = null) : array
    {
        if (empty($repository))
            $this->selectEtFrom();
        else
            $this->creerSelectFromDepuisUnAutreQueryBuilder($repository, 'T');
        $this->whereLike($text, "prenomUtilisateur", 'T');
        $this->andWhereLike($text, "nomUtilisateur", 'T');
        $this->andWhereLike($text, "loginUtilisateur", 'T');
        return $this->executeQueryEtConstruirDataObjects();
    }

    public function creerDataObject(string $login, ?string $email = null, ?string $nom = null, ?string $prenom = null, ?int $id = null)
    {
        return $this->mapper->toDataObject(['loginUtilisateur' => $login, 'emailUtilisateur' => $email, 'nomUtilisateur' => $nom , 'prenomUtilisateur' => $prenom, 'idUtilisateur' => $id ]);
    }
}