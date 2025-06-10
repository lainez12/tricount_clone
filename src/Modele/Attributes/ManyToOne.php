<?php
namespace App\VeryBadSplit\Modele\Attributes;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class ManyToOne extends AbstractRelationship
{
    /*
     * Many to One, c'est 1 : n en bd, pas de table extra, c'est une DataObject, peut être obligatoire
     * Example Evenement → Utilisateur
     * Donc on a besoin du joinColumns (notre id = NomId dans l'autre table Entity),
     * le nom de la table Entity (joinTable),
     * Le target donne la class de l'autre Entity et son Mapper
     */
    public function __construct(
        string $targetEntity,
        string $targetMapper,
        string $name,
        string $joinColumns,
        string $joinTable,
        protected bool $nullable = false,
        bool $required = true,
    ) {
        parent::__construct($targetEntity, $targetMapper, $joinColumns, $joinTable, $required, $name);
    }

    public function getType(): RelationshipType
    {
        return RelationshipType::ManyToOne;
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }
}