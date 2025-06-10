<?php
namespace App\VeryBadSplit\Modele\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
interface RelationshipInterface
{
    public function getType(): RelationshipType;
    public function getTargetEntity(): string;
    public function getTargetMapper(): string;
    public function isRequired(): bool;
}