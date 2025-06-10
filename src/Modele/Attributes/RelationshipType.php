<?php

namespace App\VeryBadSplit\Modele\Attributes;

enum RelationshipType
{
    case ManyToMany;
    case ManyToOne;
    case OneToMany;
    case OneToOne;
}
