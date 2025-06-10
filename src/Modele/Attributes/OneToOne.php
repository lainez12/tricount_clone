<?php
namespace App\VeryBadSplit\Modele\Attributes;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class OneToOne extends AbstractRelationship
{
    /*
     * One to One, c'est 1 : 1 en bd, pas de table extra, c'est une DataObject, peut être obligatoire
     * Example Post → PostDetails
     * Donc on a besoin du joinColumns (notre id = NomId dans l'autre table Entity),
     * le nom de la table Entity (joinTable),
     * Le target donne la class de l'autre Entity et son Mapper
     */
    public function __construct(
        string $targetEntity,
        string $targetMapper,
        string $name,
        ?string $joinColumns,
        ?string $joinTable,
        protected bool $nullable = true,
        bool $required = false
    ) {
        parent::__construct($targetEntity, $targetMapper, $joinColumns, $joinTable, $required, $name);
    }

    public function getType(): RelationshipType
    {
        return RelationshipType::OneToOne;
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }
}