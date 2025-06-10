<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\DataObject\Depense;

class MapperDepense extends AbstractMapper
{
    public function __construct()
    {
        $this->metadata = new ClassMetadata(Depense::class);
    }

    public function getEntityClass(): string
    {
        return Depense::class;
    }
}