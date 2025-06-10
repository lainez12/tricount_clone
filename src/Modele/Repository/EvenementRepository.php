<?php

namespace App\VeryBadSplit\Modele\Repository;


use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\DataObject\Evenement;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Mapper\MapperInterface;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class EvenementRepository extends EntityRepository implements EvenementRepositoryInterface
{
    public function __construct(QueryBuilder $queryBuilder, #[Autowire('@evenement_mapper')] MapperInterface $mapper, #[Autowire('@utilisateur_mapper')] private MapperInterface $mapperUtilisateur)
    {
        parent::__construct($queryBuilder, $mapper);
    }

    public function recupererParCodeSecret($code) : ?Evenement
    {
        /** @var Evenement $evenement*/
        $evenement = $this->recupererUnParAttribut("codeSecretEvenement", $code);
        if (empty($evenement)) {
            throw new RepositoryException("Evenement n'existe pas",404, TypeMessageFlash::WARNING->value);
        }
        $evenement = $this->recupererMemebresEtDepense($evenement->getId());
        return $evenement;
    }

    public function creerDataObject($titre) : ?Evenement
    {
        /** @var Evenement $evenement*/
        $evenement = $this->mapper->toDataObject(['titreEvenement' => $titre]);
        $evenement->setCodeSecret(uniqid());
        return $evenement;
    }

    public function recupererMembres(int $idEvenement): Evenement
    {
        $nomRelation = 'membres';
        $nomGroupAlias = 'membres';
        $nomFunction = 'ajouterMembre';
        /** @var Evenement $evenement */
        $evenement = $this->recupererAvecUneRelationManyToMany($idEvenement, $nomRelation, $nomGroupAlias, $nomFunction);
        return $evenement;
    }

    public function recupererDepenses(int $idEvenement) : Evenement
    {
        $nomRelation = 'depenses';
        $nomGroupAlias = 'depenseEvenement';
        $nomFunction = 'ajouterDepense';
        /** @var Evenement $evenement*/
        $evenement = $this->recupererAvecUneRelationOneToMany($idEvenement, $nomRelation, $nomGroupAlias, $nomFunction);
        return $evenement;
    }


    public function recupererMemebresEtDepense(int $idEvenement): Evenement
    {
        $evenementAvecMemebres = $this->recupererMembres($idEvenement);
        $evenementAvecDepenses = $this->recupererDepenses($idEvenement);
        $evenementAvecDepenses->setMembres($evenementAvecMemebres->getMembres());
        return $evenementAvecDepenses;
    }

    public function ajouterMembre(int $idEvenement, int $idMembre)
    {
        /** @var ManyToMany $relationMembres */
        $relationMembres = $this->mapper->recupererRelation('membres');
        $this->insertIntoRelationManyToMany($relationMembres,$idEvenement,$idMembre);
    }

    public function effacerMembre(int $idEvenement, int $idMembre)
    {
        /** @var ManyToMany $relationMembres */
        $relationMembres = $this->mapper->recupererRelation('membres');
        $this->deleteFromRelationManyToMany($relationMembres,$idEvenement,$idMembre);
    }

    public function recupererTableUtilisateursMoinsRelationsMembreParId(int $idEvenement) : array
    {
        $relationMembre = $this->mapper->recupererRelation('membres');
        $mapperUtilisateur = new ($relationMembre->getTargetMapper())();
        $this->creerQueryPourNonMembres($idEvenement);
        return $this->executeEtConstruirArrayAvecAutreMapper($mapperUtilisateur);
    }

    public function creerQueryPourNonMembres(int $idEvenement) : void {
        $relationMembre = $this->mapper->recupererRelation('membres');
        $mapperUtilisateur = new ($relationMembre->getTargetMapper())();
        $nameIdThis = $this->mapper->getPrimaryKeyNames();
        $inverseTable = $relationMembre->getInversedTable();
        $idInverseTable = $relationMembre->getInversedId();
        $idJoinTable = $relationMembre->getJoinId();
        $joinTable =  $relationMembre->getJoinTable();
        $this->recupereTousMinusRelationManyToMany($mapperUtilisateur, $nameIdThis, $inverseTable, $idInverseTable, $joinTable, $idJoinTable,$idEvenement);
    }

    public function recuperEvenementsDunMembreAvecMembre(int $idMembre) : array {
        return $this->recupererAvecUneRelationManyToManyEtWhere('idUtilisateur',$idMembre, 'membres', 'membres', 'membres','ajouterMembre');
    }
}