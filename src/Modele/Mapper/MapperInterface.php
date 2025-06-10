<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\Attributes\AbstractRelationship;
use App\VeryBadSplit\Modele\Attributes\RelationshipInterface;
use App\VeryBadSplit\Modele\DataObject\DataObject;

interface MapperInterface
{
    public function toEntity(array $data): DataObject;
    public function fromEntity(DataObject $entity): array;
    public function getNameColumns(): array;
    public function getTableName(): string;
    public function getPrimaryKeyNames(): string;
    public function getEntityClass(): string;
    public function isAcceptAttribut(string $nameAttribut): bool;
    public function hasJoinsRequired(): bool;
    public function getJoinsRequired(): array;
    public function getNameColumnsRequired(): array;
    function getColumns(): array;
    function getColumnsRequired(): array;
    function getClassName(): string;
    function getNamesJoins() : array;
    function getNamesJoinsRequired() : array;
    public  function toDataObject(array $data) : DataObject;
    public function recupererRelation(string $nomRelation): AbstractRelationship;

    public function toEntityArray(array $results) : array;
}