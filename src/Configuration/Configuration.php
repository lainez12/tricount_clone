<?php

namespace App\VeryBadSplit\Configuration;

class Configuration
{
    public ConfigurationBDDInterface $configurationBDD;

    static public function getDebug(): bool
    {
        return true;
    }

    public static function getDureeExpirationSession() : string
    {
        // Durée d'expiration des sessions en secondes
        return 3600;
    }
}