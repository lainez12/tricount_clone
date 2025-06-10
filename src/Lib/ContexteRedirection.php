<?php

namespace App\VeryBadSplit\Lib;

class ContexteRedirection
{
    protected static string $route;
    protected static array $valeurs = [];
    protected static bool $isRedirection = false;
    public static function setRoute(string $route, array $valeurs = []): void
    {
        self::$route = $route;
        self::$valeurs = $valeurs;
        static::$isRedirection = true;
    }

    public static function isRedirection(): bool
    {
        return static::$isRedirection;
    }

    public static function getRoute(): string
    {
        return self::$route;
    }
    public static function getValeurs(): array
    {
        return self::$valeurs;
    }
}