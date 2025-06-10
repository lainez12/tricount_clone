<?php
namespace App\VeryBadSplit\Modele\Attributes;

use App\VeryBadSplit\Modele\Mapper\MapperInterface;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
abstract class AbstractRelationship implements RelationshipInterface
{
    public function __construct(
        protected string $targetEntity,
        protected string $targetMapper,
        protected string $joinColumns,
        protected string $joinTable,
        protected bool $required,
        protected ?string $name,
    ) {
    }

    public function getTargetEntity(): string
    {
        return $this->targetEntity;
    }

    public function getTargetMapper(): string
    {
        return $this->targetMapper;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getJoinTable(): ?string
    {
        return $this->joinTable;
    }
    public function getJoinColumns(): ?string
    {
        return $this->joinColumns;
    }
}