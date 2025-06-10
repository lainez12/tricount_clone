<?php

namespace App\VeryBadSplit\Modele\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)] // Pour appliquer qu'à des class
class Table
{
    public function __construct(
        public string $name
    ) {}
}