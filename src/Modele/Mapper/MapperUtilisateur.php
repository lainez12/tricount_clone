<?php

namespace App\VeryBadSplit\Modele\Mapper;

use App\VeryBadSplit\Modele\Attributes\Column;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\DataObject\DataObject;
use InvalidArgumentException;
use ReflectionClass;

class MapperUtilisateur extends AbstractMapper
{

    public function __construct()
    {
        $this->metadata = new ClassMetadata(Utilisateur::class);
    }

    public function getEntityClass(): string
    {
        return Utilisateur::class;
    }
}