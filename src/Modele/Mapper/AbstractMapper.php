<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\Attributes\AbstractRelationship;
use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\Attributes\ManyToOne;
use App\VeryBadSplit\Modele\Attributes\OneToOne;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use DateTime;

abstract class AbstractMapper implements MapperInterface
{
    protected ClassMetadata $metadata;

    public function toEntity(array $data, bool $joinsRequired = true): DataObject
    {
        $class = $this->getEntityClass();
        $entity = new $class();
        /** @var Column $column */
        foreach ($this->getColumns() as $property => $column) {
            if (!array_key_exists($column->getName(), $data) && $column->isRequired()) {
                throw new \InvalidArgumentException("l'attribut required $property' n'est pas present");
            }
                $entity->{$property} = $this->getValueCorrectToEntity($data[$column->getName()]);
        }
        if ($this->metadata->primaryKey && isset($data[$this->metadata->primaryKey]))
            $entity->{'id'} = $data[$this->metadata->primaryKey];
        if (!$joinsRequired) {
            return $entity;
        }
        /** @var OneToOne|ManyToOne $join */
        foreach ($this->metadata->joinsRequired as $propertyName => $join){
            $entity->{$propertyName} = $this->dataToEntityJoin(json_decode($data[$join->getJoinTable()],true)[0], $join->getTargetMapper());
        }
        return $entity;
    }

    public function toEntityArray(array $results) : array
    {
        $dataObject = [];
        foreach ($results as $result){
            $dataObject[] = $this->toEntity($result);
        }
        return $dataObject;
    }

    public  function toDataObject(array $data) : DataObject
    {
        //on verifi que les keys soit valide comment inputs de la bd
        foreach ($data as $key => $value) {
            if (!$this->isAcceptAttribut($key)) {
                throw new \InvalidArgumentException("la clé '$key' n'est pas valide pour l'entity " . $this->getClassName());
            }
        }
        // on fait l'object avec les setter
        $class = $this->getEntityClass();
        $entity = new $class();
        foreach ($this->getColumns() as $property => $column) { //vraies columnes
            if(isset($data[$column->getName()])) {
                $entity->{$property} = $this->getValueCorrectToEntity($data[$column->getName()]);
            }
        }
        return $entity;
    }

    private function dataToEntityJoin(array $data, string $mapperClass): DataObject
    {
        /** @var MapperInterface $mapper*/
        $mapper = new $mapperClass();
        $class = $mapper->getEntityClass();
        $entity = new $class();
        /** @var Column $column */
        foreach ($mapper->getColumns() as $property => $column) {
            if (!in_array($column->getName(), array_keys($data)) && $column->isRequired()) {
                throw new \InvalidArgumentException("l'attribut required $property' n'est pas present dans le join");
            }
            $entity->{$property} = $this->getValueCorrectToEntity($data[$column->getName()]);
        }
        return $entity;
    }

    public function fromEntity(DataObject $entity): array
    {
        $data = [];

        $this->ajouterData($this->metadata->columns, $entity, $data);
        $this->ajouterData($this->metadata->oneToOne, $entity, $data);
        $this->ajouterData($this->metadata->manyToOne, $entity, $data);
        return $data;
    }

    private function ajouterData(array $donnes, DataObject $entity, array &$data) : void
    {
        /** @var Column|OneToOne|ManyToOne $rel */
        foreach ($donnes as $propertyName => $property) {
            $value = $entity->{$propertyName};
            $this->verificationProprieteNullOuRequired($property, $value,$propertyName);
            if ($property instanceof Column && $property->isId() && empty($value))
                continue;
            $data[':'.$property->getName()] = $this->getValueCorrectToFrom($value, $property);
        }
    }
    /**
     * @param Column|OneToOne|ManyToOne $property
     * */
    private function verificationProprieteNullOuRequired($property, mixed $value, string $propertyName)
    {
        if ((!$property->isNullable() && empty($value)))
            if ($property instanceof Column && !$property->isId())
                throw new \InvalidArgumentException("'$propertyName' ne peut pas être null");
    }

    private function getValueCorrectToFrom($value, $nameProperty): null|string|int|float|bool
    {
        if ($value instanceof DataObject) {
            return $value->getId();
        } elseif (is_string($value) || is_int($value) || is_float($value) || is_bool($value) || is_null($value)) {
            return $value;
        } elseif ($value instanceof \DateTime) {
            return $value->format('Y-m-d H:i:s');
        } elseif (is_array($value)) {
            return serialize($value);
        }
        throw new \InvalidArgumentException("la valeur du '$nameProperty' ('$value') ne peut pas être insert dans la bd");
    }

    private function getValueCorrectToEntity($value)
    {

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            try {
                $date = new DateTime($value);
                return $date;
            } catch (\Exception $e) {
            }
        }
        return $value;
    }

    public function isAcceptAttribut(string $nameAttribut): bool
    {
        return in_array($nameAttribut, $this->metadata->nameColumns) ||
            in_array($nameAttribut, $this->metadata->namesJoins);
    }

    public function getPrimaryKeyNames(): string
    {
        return $this->metadata->primaryKey;
    }
    public function getTableName(): string
    {
        return $this->metadata->tableName;
    }

    public function getNameColumns(): array
    {
        return $this->metadata->nameColumns;
    }

    public function getNameColumnsRequired(): array
    {
        return $this->metadata->nameColumnsRequired;
    }

    public function hasJoinsRequired(): bool
    {
        return !empty($this->metadata->joinsRequired);
    }

    public function getJoinsRequired(): array
    {
        return $this->metadata->joinsRequired;
    }

    function getColumns(): array
    {
        return $this->metadata->columns;
    }

    function getColumnsRequired(): array
    {
        return $this->metadata->columnsRequired;
    }
    function getClassName(): string
    {
        return $this->metadata->entityClass;
    }

    function getNamesJoins() : array
    {
        return $this->metadata->namesJoinsRequired;
    }

    function getNamesJoinsRequired() : array
    {
        return $this->metadata->namesJoinsRequired;
    }

    function recupererRelation(string $nomRelation): AbstractRelationship
    {
        if (!isset($this->metadata->getRelation()[$nomRelation])) {
            throw new \InvalidArgumentException("La relation '$nomRelation' n'existe pas dans le mapper " . $this->getClassName());
        }
        return $this->metadata->getRelation()[$nomRelation];
    }

    public function toEntityManyToMany(array $data, string $classMapper, string $nomArray, string $functionAjouterRelation): DataObject
    {
        $dataObject = $this->toEntity($data[0]);
        $donnes = json_decode($data[0][$nomArray], true);
        foreach ($donnes as $d)
        {
            /** @var MapperInterface $mapperObject*/
            $mapperObject = new $classMapper();
            if (empty($d[$mapperObject->getPrimaryKeyNames()]))
                continue;
            $dataObjectForeing = $mapperObject->toEntity($d,false);
            $dataObject->$functionAjouterRelation($dataObjectForeing);
        }
        return $dataObject;
    }

    public function toEntitiesManyToMany(array $entitiesPrincipal, string $classMapper, string $nomArray, string $functionAjouterRelation): array
    {
        $dataObjects = [];
        foreach ($entitiesPrincipal as $entityData)
        {
            $dataObject = $this->toEntity($entityData);
            $entitiesForeing = json_decode($entityData[$nomArray], true);
            /** @var MapperInterface $mapperObject*/
            $mapperObject = new $classMapper();
            foreach ($entitiesForeing as $entityF){
                $dataObjectMany = $mapperObject->toEntity($entityF,false);
                $dataObject->$functionAjouterRelation($dataObjectMany);
            }
            $dataObjects[] = $dataObject;
        }
        return $dataObjects;
    }
}