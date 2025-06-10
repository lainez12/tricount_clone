<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\DataObject\Depense;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Mapper\MapperInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class DepenseRepository extends EntityRepository implements DepenseRepositoryInterface
{
    public function __construct(QueryBuilder $queryBuilder, #[Autowire('@depense_mapper')] MapperInterface $mapper)
    {
        parent::__construct($queryBuilder, $mapper);
    }
    /**
     * @param Utilisateur[] $utilisateurs
     * */
    public function ajouterParticipants(array $utilisateurs, int $idDepense)
    {
        /** @var ManyToMany $relationPariticipants*/
        $relationPariticipants = $this->mapper->recupererRelation('participants');
        foreach ($utilisateurs as $utilisateur) {
            $this->insertIntoRelationManyToMany($relationPariticipants,$idDepense,$utilisateur->getId());
        }
    }

    public function creerDataObject(float $montant, string $titre, int $idPayeur, int $idEvenent, ?string $localisationXY = null): Depense
    {
        /** @var Depense $depense*/
        $dataObject = ['titreDepense' => $titre, "montantDepense" => $montant, "dateDepense" => (new \DateTime())->format('Y-m-d H:i:s')];
        if ($localisationXY !== null) {
            $dataObject['locationXY'] = $localisationXY;
        }
        $depense = $this->mapper->toDataObject($dataObject);
        $relationEvenement = $this->mapper->recupererRelation('evenement');
        $relationPayeur = $this->mapper->recupererRelation('payeur');
        $payeur = (new ($relationPayeur->getTargetMapper())())->toDataObject(['idUtilisateur' => $idPayeur]);
        $evenement = (new ($relationEvenement->getTargetMapper())())->toDataObject(['idEvenement' => $idEvenent]);
        $depense->setPayeur($payeur);
        $depense->setEvenement($evenement);
        return $depense;
    }

    public function recupererDepenseAvecParticipants(int $idDepense): Depense
    {
        $nomRelation = 'participants';
        $nomGroupAlias = 'participantsDepense';
        $nomFunction = 'ajouterParticipant';
        /** @var Depense $depense */
        $depense = $this->recupererAvecUneRelationManyToMany($idDepense, $nomRelation, $nomGroupAlias, $nomFunction);
        return $depense;
    }

    public function recupererPartirIdEvenementAvecParticipants(int $idEvenement) : array
    {
        $nomRelation = 'participants';
        $nomGroupAlias = 'participantsDepense';
        $nomFunction = 'ajouterParticipant';
        /** @var Depense $depense */
        $depenses = $this->recupererAvecUneRelationManyToManyEtWhere('idEvenement',$idEvenement, 'Evenements',$nomRelation, $nomGroupAlias, $nomFunction);
        return $depenses;
    }

    public function effacerParticipant(int $idEvenement, int $idParticipant): void
    {
        /** @var ManyToMany $relationParticipant */
        $relationParticipant = $this->mapper->recupererRelation('participants');
        $this->deleteFromRelationManyToMany($relationParticipant,$idEvenement, $idParticipant);
    }
}