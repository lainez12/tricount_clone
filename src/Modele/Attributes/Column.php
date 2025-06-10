<?php

namespace App\VeryBadSplit\Modele\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)] // Pour appliquer qu'aux attributs
class Column
{
    public function __construct(
        public string $name,
        public bool $required = false,
        public $nullable = true,
        public bool $id = false
    ) {}

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isId(): bool
    {
        return $this->id;
    }
}