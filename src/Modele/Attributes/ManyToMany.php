<?php
namespace App\VeryBadSplit\Modele\Attributes;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class ManyToMany extends AbstractRelationship
{
    /*
     * Many to Many, c'est n : n en bd, une table extra, c'est une array, pas obligatoire normalement
     * Example Film → Classification
     * Donc on a besoin du joinColumns (notre id = NomId dans la table extra),
     * le nom de la table extra (joinTable),
     * le nom de la table Entity (inversedTable) et son join (inverseJoinColumns)
     * Le target donne la class de l'autre Entity et son Mapper
     */
    public function __construct(
        string $targetEntity,
        string $targetMapper,
        string $joinTable,
        string $joinColumns,
        protected string $joinId,
        protected string $inversedTable,
        protected string $inverseJoinColumns,
        protected string $inversedId,
        bool $required = false,
    ) {
        parent::__construct($targetEntity, $targetMapper, $joinColumns, $joinTable, $required, null);
    }

    public function getType(): RelationshipType
    {
        return RelationshipType::ManyToMany;
    }


    public function getInverseJoinColumns(): string
    {
        return $this->inverseJoinColumns;
    }

    public function getInversedTable(): string
    {
        return $this->inversedTable;
    }

    public function getInversedId(): string
    {
        return $this->inversedId;
    }

    public function getJoinId(): string
    {
        return $this->joinId;
    }
}