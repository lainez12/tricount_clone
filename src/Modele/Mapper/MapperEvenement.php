<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\DataObject\Evenement;

class MapperEvenement extends AbstractMapper
{

    public function __construct()
    {
        $this->metadata = new ClassMetadata(Evenement::class);
    }

    public function getEntityClass(): string
    {
        return Evenement::class;
    }
}