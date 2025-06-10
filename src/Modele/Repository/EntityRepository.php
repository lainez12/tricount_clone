<?php
namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\Attributes\AbstractRelationship;
use App\VeryBadSplit\Modele\Attributes\ManyToMany;
use App\VeryBadSplit\Modele\Attributes\OneToMany;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use App\VeryBadSplit\Modele\Mapper\MapperInterface;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;

abstract class EntityRepository implements EntityRepositoryInterface
{
    private array $joinsExtraManyToMany = [];
    private array $joinsExtraOneToMany = [];
    public function __construct(private QueryBuilder $queryBuilder, protected MapperInterface $mapper)
    {
    }

    protected function selectEtFrom()
    {
        if ($this->mapper->hasJoinsRequired()) {
            $this->selectAvecGroupsJoinsRequired();
            $this->fromEtJoinRequired();
        }else{
            $tableName = $this->mapper->getTableName();
            $this->queryBuilder
                ->select()
                ->from($tableName);
        }
    }

    protected function where(string $nomAttribut, string $valeur, ?string $tableJoin = null)
    {
        $condition = '';
        if ($this->mapper->hasJoinsRequired()){
            if (empty($tableJoin)){
                if ($this->mapper->isAcceptAttribut($nomAttribut))
                    $condition .= $this->mapper->getTableName().".";
                else
                    throw new \Exception("Where sur attribut foreing dans une query avec joins");
            } else{
                $condition .= $tableJoin.".";
            }
        }
        $condition .= $nomAttribut." = :tag".$valeur;
        $this->queryBuilder
            ->where($condition)
            ->params([":tag".$valeur => $valeur]);
    }

    public function selectAvecGroupsJoinsRequired(): void
    {
        $columns = $this->mapper->getNameColumns();
        unset($columns['id']);
        $columns['id'] = $this->mapper->getTableName().'.'. $this->mapper->getPrimaryKeyNames();
        $joinsRequired = $this->mapper->getJoinsRequired();
        $this->queryBuilder->select(implode(", ", $columns));
        /** @var AbstractRelationship $relationShip */
        foreach ($joinsRequired as $relationShip) {
            /** @var MapperInterface $mapperJoin */
            $mapperJoin = new ($relationShip->getTargetMapper())();
            $this->queryBuilder->selectAvecJoinToJson($mapperJoin->getTableName(), $mapperJoin->getNameColumns());
        }
    }

    public function groupJSONselect(string $nomTable, array $columns, string $nomGroup)
    {
        $this->queryBuilder->selectAvecJoinToJson($nomTable,$columns,$nomGroup);
    }

    public function groupJSONselectOneToMany(string $nomTable, array $columns, string $nomGroup, string $idTable)
    {
        $this->queryBuilder->selectAvecJoinToJson($nomGroup,$columns);
        $this->joinsExtraOneToMany[] = [
            "table" => $nomTable,
            "alias" => $nomGroup,
            "idTable" => $idTable
        ];
    }

    public function groupJsonSelectToRelationManyToMany(string $nomTableInversed, string $alias, array $columns, string $nomGroup, string $tableJoin, string $idJoin, string $conditionJoin, string $idInversed)
    {
        $this->groupJSONselect($alias, $columns, $nomGroup);
        $this->joinsExtraManyToMany[] = [
            "tableInversed" => $nomTableInversed,
            "alias" => $alias,
            "idInversed" => $idInversed,
            "tableJoin" => $tableJoin,
            "idJoin" => $idJoin, // join $nomTableInversed $alias on $alias . $idInversed = $tableJoin . $idJoin
            "JoinToThisTable" => $conditionJoin // left join $tablejoin on $conditionJoin
        ];
    }

    public function recupererTous(): array
    {
        $this->selectEtFrom();
        return $this->executeQueryEtConstruirDataObjects();
    }

    public function recupererTousOrdonnesPar(array $attributs, string $direction = 'ASC')
    {
        $this->selectEtFrom();
        foreach ($attributs as $value) {
            if (!$this->mapper->isAcceptAttribut($value))
                throw new RepositoryException("Erreur du serveur, (query)", 500, TypeMessageFlash::DANGER->value);
        }
        $fiels = implode(',', $attributs);
        $this->queryBuilder->orderBy($fiels, $direction);
        return $this->executeQueryEtConstruirDataObjects();
    }

    public function recupererParId($id): ?DataObject
    {
        $primaryKey = $this->mapper->getPrimaryKeyNames();
        $this->selectEtFrom();
        $this->queryBuilder
            ->where("{$this->mapper->getTableName()}.$primaryKey = :tag")
            ->params([":tag" => $id]);
        $result = $this->executeQueryEtConstruirDataObjects();
        return count($result) > 0 ? $result[0] : null;
    }

    function recupererUnParAttribut(string $nomAttribut, $valeur): ?DataObject
    {
        if (!$this->mapper->isAcceptAttribut($nomAttribut))
            throw new RepositoryException("Erreur du serveur, (query)", 500, TypeMessageFlash::DANGER->value);
        $this->selectEtFrom();
        $this->queryBuilder
            ->where("$nomAttribut = :tag")
            ->params([":tag" => $valeur]);
        $result = $this->executeQueryEtConstruirDataObjects();
        return count($result) > 0 ? $result[0] : null;
    }
    
    

    function recupererTousParAttribut(string $nomAttribut, $valeur, string $alias = ''): ?array
    {
        if ($alias != '')
            $alias = "$alias.";
        if (!$this->mapper->isAcceptAttribut($nomAttribut))
            throw new \Exception("l'attribut $nomAttribut n'est pas valide");
        $this->selectEtFrom();
        $this->queryBuilder
            ->where("{$alias}$nomAttribut = :tag")
            ->params([":tag" => $valeur]);
        $result = $this->executeQueryEtConstruirDataObjects();
        return count($result) > 0 ? $result : null;
    }
    public function recupererParIdAvecJoins(int $id): ?DataObject
    {
        $tableName = $this->mapper->getTableName();
        $primaryKey = $this->mapper->getPrimaryKeyNames();
        return null;
    }

    public function creer(DataObject $object): void
    {
        $tableName = $this->mapper->getTableName();
        $data = $this->mapper->fromEntity($object);
        $columnsArray = array_merge($this->mapper->getNameColumnsRequired(), $this->mapper->getNamesJoinsRequired());
        $columns = implode(', ', $columnsArray);
        $placeholders = implode(', ',array_keys($data));
        $this->queryBuilder->insert($tableName,$columns)
            ->values($placeholders)
            ->params($data)
            ->execute();
    }

    public function miseAJour(DataObject $dataObject, $id): void
    {
        $tableName = $this->mapper->getTableName();
        $data = $this->mapper->fromEntity($dataObject);
        $primaryKey = $this->mapper->getPrimaryKeyNames();
        $columns = array_merge($this->mapper->getNameColumns(), $this->mapper->getNamesJoinsRequired());
        $set = implode(', ', array_map(function ($column) use ($data) {
            return "$column = :$column";
        }, $columns));
        $this->queryBuilder
            ->update($tableName,$set)
            ->where("$primaryKey = :id")
            ->params(array_merge($data, [':id' => $id]))
            ->execute();
    }

    public function effacer($id): void
    {
        $tableName = $this->mapper->getTableName();
        $primaryKey = $this->mapper->getPrimaryKeyNames();
        $this->queryBuilder
            ->delete($tableName)
            ->where("$primaryKey = :key")
            ->params(["key" => $id])
            ->execute();
    }

    public function getMaxIdPlusUn() : int
    {
        $nomCle = $this->mapper->getPrimaryKeyNames();
        $row = $this->queryBuilder
            ->select("max($nomCle) as id")
            ->from($this->mapper->getTableName())
            ->execute();
        return ($row && $row[0]['id'] !== null) ? ((int) $row[0]['id'] + 1) : 1;
    }

    public function getDernierId() : int {
        $row = $this->queryBuilder->idLastInsert();
        return (int) $row[0]['id'] ?? 0;
    }

    private function nettoyer() : void
    {
        $this->joinsExtraManyToMany = [];
        $this->joinsExtraOneToMany = [];
    }
    protected function executeQueryEtConstruirDataObjects(): ?array
    {
        $results = $this->queryBuilder->execute();
        $this->nettoyer();
        return array_map(function ($result) {
            return $this->mapper->toEntity($result);
        }, $results);
    }

    protected function executeQueryManyToManyEtContruir($classMapper, $nomGroup, $nomFunctionAjouterRelation) : ?DataObject
    {
        $results = $this->queryBuilder->execute();
        $this->nettoyer();
        return $this->mapper->toEntityManyToMany($results, $classMapper, $nomGroup, $nomFunctionAjouterRelation);
    }

    protected function executeQueryManyToManyEtContruirPlusieurs($classMapper, $nomGroup, $nomFunctionAjouterRelation) : array
    {
        $results = $this->queryBuilder->execute();
        $this->nettoyer();
        return $this->mapper->toEntitiesManyToMany($results, $classMapper, $nomGroup, $nomFunctionAjouterRelation);
    }

    public function fromEtJoinRequired()
    {
        $joinsRequired = $this->mapper->getJoinsRequired();
        $tableName = $this->mapper->getTableName();
        $this->queryBuilder->from($tableName);
        /** @var AbstractRelationship $relationShip */
        foreach ($joinsRequired as $relationShip) {
            $condition = $relationShip->getJoinColumns();
            $this->queryBuilder->leftJoin($relationShip->getJoinTable(), $condition);
        }
        $this->addExtraJoins();
    }

    private function addExtraJoins() : void
    {
        if (empty($this->joinsExtraManyToMany) && empty($this->joinsExtraOneToMany))
            return;
        foreach ($this->joinsExtraManyToMany as $join) {
            $this->queryBuilder->leftJoin($join['tableJoin'], $join['JoinToThisTable']);
            $this->queryBuilder->leftJoin($join['tableInversed'].' '. $join['alias'], $join['alias'].'.'.$join['idInversed']. ' = ' . $join['tableJoin'].'.'.$join['idJoin']);
        }
        foreach ($this->joinsExtraOneToMany as $join) {
            $this->queryBuilder->leftJoin($join['table'].' '.$join['alias'], $join['alias'].'.'.$join['idTable'].' = '. $this->mapper->getTableName().'.'.$this->mapper->getPrimaryKeyNames());
        }
    }

    private function queryPourUneRelationManyToMany($relation, $nomGroupAlias, $columnsRelation) : void
    {
        $this->selectAvecGroupsJoinsRequired();
        $this->groupJsonSelectToRelationManyToMany(
            $relation->getInversedTable(),
            $nomGroupAlias,
            $columnsRelation,
            $nomGroupAlias,
            $relation->getJoinTable(),
            $relation->getJoinId(),
            $relation->getJoinColumns(),
            $relation->getInversedId()
        );
        $this->fromEtJoinRequired();
    }


    protected function recupererAvecUneRelationManyToManyEtWhere(string $attribut, int $valeur, string $alias, string $nomRelation, string $nomGroupAlias, string $nomFunction) : array
    {
        $relation = $this->mapper->recupererRelation($nomRelation);
        /** @var MapperInterface $mapperRelation*/
        $mapperRelation = new ($relation->getTargetMapper())();
        $this->queryPourUneRelationManyToMany($relation, $nomGroupAlias, $mapperRelation->getNameColumns());
        $condition = $alias.".".$attribut." = :tag".$attribut;
        $this->queryBuilder->where($condition)
            ->params([":tag".$attribut => $valeur]);
        $resultats = $this->executeQueryManyToManyEtContruirPlusieurs($relation->getTargetMapper(), $nomGroupAlias, $nomFunction);
        return $resultats;
    }

    protected function recupererAvecUneRelationManyToMany(int $id, string $nomRelation, string $nomGroupAlias, string $nomFunction) : ?DataObject
    {

        $relation = $this->mapper->recupererRelation($nomRelation);
        /** @var MapperInterface $mapperRelation*/
        $mapperRelation = new ($relation->getTargetMapper())();
        $this->queryPourUneRelationManyToMany($relation, $nomGroupAlias, $mapperRelation->getNameColumns());
        $this->where($this->mapper->getPrimaryKeyNames(), $id, $this->mapper->getTableName());
        $dataobject= $this->executeQueryManyToManyEtContruir($relation->getTargetMapper(), $nomGroupAlias, $nomFunction);
        if ($dataobject === null){
            throw new RepositoryException("Aucun objet trouvé avec l'ID $id pour la relation $nomRelation.", 404, TypeMessageFlash::WARNING->value);
        }
        return $dataobject;
    }

    protected function recupererAvecUneRelationOneToMany(int $id, string $nomRelation, string $nomGroupAlias, string $nomFunction): DataObject
    {
        $this->selectAvecGroupsJoinsRequired();
        /** @var OneToMany $relation*/
        $relation = $this->mapper->recupererRelation($nomRelation);
        /** @var MapperInterface $mapperRelation*/
        $mapperRelation = new ($relation->getTargetMapper())();
        $this->groupJSONselectOneToMany(
            $relation->getJoinTable(),
            $mapperRelation->getNameColumns(),
            $nomGroupAlias,
            $relation->getIdJoid()
        );
        $this->fromEtJoinRequired();
        $this->where($this->mapper->getPrimaryKeyNames(), $id, $this->mapper->getTableName());
        return $this->executeQueryManyToManyEtContruir($relation->getTargetMapper(), $nomGroupAlias, $nomFunction);
    }

    protected function whereLike(string $like, string $attribut, string $alias = '')
    {
        if (!$this->mapper->isAcceptAttribut($attribut))
            throw new \Exception("Attribut $attribut n'est pas valide", 403);

        $this->queryBuilder->whereLikeDebutFin($alias.'.'.$attribut, ':'.$attribut.'Tag');
        $this->queryBuilder->params([':'.$attribut.'Tag' => '%'.$like.'%']);
    }

    protected function andWhereLike(string $like, string $attribut, string $alias = ''): void
    {
        $this->queryBuilder->or();
        $this->whereLike($like, $attribut, $alias);
    }

    protected function insertIntoRelationManyToMany(ManyToMany $relation, int $idThis, int $idJoinTable)
    {
        $nameIdThis = $this->mapper->getPrimaryKeyNames();
        $nameIdJoinTable = $relation->getJoinId();
        $colums = [$nameIdThis => $idThis,$nameIdJoinTable => $idJoinTable];
        $columsTag = [':'.$nameIdThis => $idThis, ':'.$nameIdJoinTable => $idJoinTable];
        $this->queryBuilder
        ->insert($relation->getJoinTable(), implode(', ', array_keys($colums)))
        ->values(implode(', ', array_keys($columsTag)))
        ->params($columsTag);
        return $this->executeQueryEtConstruirDataObjects();
    }

    protected function deleteFromRelationManyToMany(ManyToMany $relation, int $idThis, int $idJoinTable)
    {
        $nameIdThis = $this->mapper->getPrimaryKeyNames();
        $nameIdJoinTable = $relation->getJoinId();
        $columsTag = [':'.$nameIdThis => $idThis, ':'.$nameIdJoinTable => $idJoinTable];
        $this->queryBuilder
            ->delete($relation->getJoinTable())
            ->where("$nameIdThis = :$nameIdThis")
            ->andWhere("$nameIdJoinTable = :$nameIdJoinTable")
            ->params($columsTag)
            ->execute();
    }

    protected function recupereTousMinusRelationManyToMany(MapperInterface $mapperRelation, $nameIdThis,$inverseTable,$idInverseTable, $joinTable, $idJoinTable, int $idThis)
    {
        $columns1 = implode(
            ", ",
            array_map(function ($column) {
                return 'principal.'.$column;
            },$mapperRelation->getNameColumns())
        );
        $columns2 = implode(
            ", ",
            array_map(function ($column) {
                return 'second.'.$column;
            },$mapperRelation->getNameColumns())
        );
        $this->queryBuilder
            ->select($columns1)
            ->from($inverseTable . ' principal')
            ->minus()
            ->select($columns2)
            ->from($inverseTable . ' second')
            ->leftJoin($joinTable, 'second.'.$idInverseTable.' = '.$joinTable.'.'.$idJoinTable )
            ->where($joinTable.'.'. $nameIdThis.' = :'.$nameIdThis)
            ->params([':'.$nameIdThis => $idThis]);
    }

    protected function executeEtConstruirArrayAvecAutreMapper(MapperInterface $mapper) : array
    {
        $resultats = $this->queryBuilder->execute();
        $this->nettoyer();
        return $mapper->toEntityArray($resultats);
    }

    protected function recupererRelationManyToManyMinusRelationManyToMany(ManyToMany $relationThis, ManyToMany $relationExterne, int $idThis)
    {
        //ils sont deux relatiosn qui ont la meme table pour InverseTable, et on veut apliquer le where avec sur la table This
        $classMapper = $relationThis->getTargetMapper();
        /** @var MapperInterface $mapperRelationThis*/
        $mapperRelationThis = new $classMapper();
        $columns1 = implode(
            ", ",
            array_map(function ($column) {
                return 'principal.'.$column;
            },$mapperRelationThis->getNameColumnsRequired())
        );
        $columns2 = implode(
            ", ",
            array_map(function ($column) {
                return 'second.'.$column;
            },$mapperRelationThis->getNameColumnsRequired())
        );
    }

    public function creerSelectFromDepuisUnAutreQueryBuilder(EntityRepository $repository, string $alias)
    {
        $repository->queryBuilder->groupByFinal();
        $from = '('.$repository->queryBuilder->getSQL().') as '.$alias;
        $parametres = $repository->queryBuilder->getParams();
        $this->queryBuilder->nettoyage();
        $this->queryBuilder
            ->select()
            ->from($from)
            ->params($parametres);
    }


}