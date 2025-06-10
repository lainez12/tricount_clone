<?php
namespace App\VeryBadSplit\Modele\Attributes;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class OneToMany extends AbstractRelationship
{
    /*
     * One to Many, c'est n : 1 en bd, pas de table extra, c'est une array, pas obligatoire normalement
     * Example Père → Fils
     * Donc on a besoin du joinColumns (notre id = NomId dans l'autre table Entity),
     * le nom de la table Entity (joinTable),
     * Le target donne la class de l'autre Entity et son Mapper
     */
    public function __construct(
        string $targetEntity,
        string $targetMapper,
        string $joinColumns,
        string $joinTable,
        private string $idJoin,
        bool $required = false,
        ?string $name = null,
    ) {
        parent::__construct($targetEntity, $targetMapper, $joinColumns, $joinTable, $required, $name);
    }

    public function getType(): RelationshipType
    {
        return RelationshipType::OneToMany;
    }

    public function getIdJoid() : string
    {
        return $this->idJoin;
    }
}
