<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Modele\DataObject\DataObject;

interface EntityRepositoryInterface
{
    public function recupererTous(): array;

    public function recupererTousOrdonnesPar(array $attributs, string $direction = 'ASC');

    public function recupererParId($id): ?DataObject;

    function recupererUnParAttribut(string $nomAttribut, $valeur): ?DataObject;

    function recupererTousParAttribut(string $nomAttribut, $valeur, string $alias = ''): ?array;

    public function recupererParIdAvecJoins(int $id): ?DataObject;

    public function creer(DataObject $object): void;

    public function miseAJour(DataObject $dataObject, $id): void;

    public function effacer($id): void;

    public function getMaxIdPlusUn(): int;

    public function getDernierId() : int;
}