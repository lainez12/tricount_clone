<?php
namespace App\VeryBadSplit\Lib;

class Conteneur
{
    private static array $listeServices = [];

    public static function ajouterService(string $nom, $service): void
    {
        self::$listeServices[$nom] = $service;
    }

    public static function recupererService(string $nom)
    {
        return self::$listeServices[$nom] ?? null;
    }
}