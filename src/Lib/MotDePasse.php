<?php

namespace App\VeryBadSplit\Lib;

use Exception;

class MotDePasse
{
    private static string $poivre = "5QcWU25xA5XriYkC4HzgVN";

    public static function hacher(string $mdpClair): string
    {
        return MotDePasse::$poivre.hash('sha256', $mdpClair);
    }

    public static function verifier(string $mdpClair, string $mdpHache): bool
    {
        return MotDePasse::hacher($mdpClair) === $mdpHache;
    }
}