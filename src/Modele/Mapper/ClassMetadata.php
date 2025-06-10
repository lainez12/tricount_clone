<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\Attributes\AbstractRelationship;
use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\Attributes\Id;
use App\VeryBadSplit\Modele\Attributes\OneToMany;
use App\VeryBadSplit\Modele\Attributes\OneToOne;
use App\VeryBadSplit\Modele\Attributes\RelationshipType;
use App\VeryBadSplit\Modele\Attributes\Table;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionProperty;

class ClassMetadata
{
    public string $tableName;
    public array $nameColumns = [];
    /** @var Column[] $columns*/
    public array $columns = [];
    public array $columnsRequired = [];
    public array $nameColumnsRequired = [];
    public ?string $primaryKey = null;

    public array $oneToOne = [];
    public array $oneToMany = [];
    public array $manyToOne = [];
    public array $manyToMany = [];
    public array $joinsRequired = [];
    public array $namesJoins = [];
    public array $namesJoinsRequired = [];
    public string $entityClass;

    public function __construct(string $entityClass)
    {
        $this->entityClass = $entityClass;
        $reflection = new ReflectionClass($entityClass);

        $tableAttr = $reflection->getAttributes(Table::class)[0] ?? null;
        if (!$tableAttr) {
            throw new InvalidArgumentException("Entity $entityClass must have #[Table] attribute.");
        }
        $this->tableName = $tableAttr->newInstance()->name;
        foreach ($reflection->getProperties() as $prop) {
            $this->parseColumn($prop);
            $this->parseRelationship($prop);
        }
    }

    private function parseColumn(ReflectionProperty $prop): void
    {
        foreach ($prop->getAttributes(Column::class) as $attr) {
            /** @var Column $column*/
            $column = $attr->newInstance();
            $this->columns[$prop->getName()] = $column;
            $this->nameColumns[$prop->getName()] = $column->name;
            if ($column->required && !$column->id) {
                $this->columnsRequired[$prop->getName()] = $this->columns[$prop->getName()];
                $this->nameColumnsRequired[$prop->getName()] = $column->getName();
            }
        }
        foreach ($prop->getAttributes(Id::class) as $attr) {
            $this->primaryKey = $this->nameColumns[$prop->getName()] ?? null;
        }
    }

    private function parseRelationship(ReflectionProperty $prop): void
    {
        foreach ($prop->getAttributes() as $attr) {
            $rel = $attr->newInstance();
            if (!$rel instanceof AbstractRelationship)
                continue;
            if ($rel->isRequired()) {
                $this->joinsRequired[$prop->getName()] = $rel;
                $this->namesJoinsRequired[$prop->getName()] = $rel->getName();
            }
            if (!empty($rel->getName()))
                $this->namesJoins[$prop->getName()] = $rel->getName();
            switch ($rel->getType()) {
                case RelationshipType::OneToOne:
                    /** @var OneToOne $rel*/
                    $this->oneToOne[$prop->getName()] = $rel;
                    $this->namesJoins[$prop->getName()] = $rel->getName();
                    break;
                case RelationshipType::OneToMany:
                    /** @var OneToMany $rel*/
                    $this->oneToMany[$prop->getName()] = $rel;
                    $this->namesJoins[$prop->getName()] = $rel->getName();
                    break;
                case RelationshipType::ManyToOne:
                    $this->manyToOne[$prop->getName()] = $rel;
                    break;
                case RelationshipType::ManyToMany:
                    $this->manyToMany[$prop->getName()] = $rel;
                    break;
            }
        }
    }

    protected function isValid(DataObject $object): bool
    {
        $reflection = new ReflectionClass($object);
        foreach ($this->columnsRequired as $propertyName => $column) {
            $property = $reflection->getProperty($propertyName);
            if (!$property->isInitialized($object)) {
                return false;
            }
        }
        foreach ($this->nameColumns as $propertyName => $columnName) {
            $property = $reflection->getProperty($propertyName);
            $value = $property->getValue($object);
            $column = $this->columns[$propertyName];
            if ($value === null && !$column->nullable) {
                return false;
            }
        }
        return true;
    }

    public function getRelation(): array
    {
        return array_merge($this->oneToOne, $this->oneToMany, $this->manyToOne, $this->manyToMany);
    }
}
