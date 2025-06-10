<?php

namespace App\VeryBadSplit\Service;

use App\VeryBadSplit\Modele\DataObject\DataObject;
use App\VeryBadSplit\Modele\DataObject\Depense;

interface ServiceDataObjectInterface
{
    public function recupererTous(): array;
    public function recupererParId(int $id): ?DataObject;
    public function supprimerParId(int $id): bool;
    public function creerInstanceDataObject($data): DataObject;
    public function enregistrerDansBD(DataObject $dataObject);
    public function mettreAJourDansBD(DataObject $dataObject, $id);
}