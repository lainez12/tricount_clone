<?php

namespace App\VeryBadSplit\Configuration;

use PDO;

class ConfigurationBDDMySQL implements ConfigurationBDDInterface
{
    private string $login = "user";
    private string $motDePasse = "password";

    /** À l'IUT, vous avez une base de données nommée comme votre login
     * @var string
     */
    private string $nomBDD = "very_bad_split";
    private string $hostname = "mysql";
    //private string $hostname = "localhost";


    /** À l'IUT, le port de MySQL est particulier : 3316
     * Ailleurs, on utilise le port par défaut : 3306
     * @var string
     */
    private string  $port = '3306';

    public function getLogin(): string
    {
        return $this->login;
    }

    public function getMotDePasse(): string
    {
        return $this->motDePasse;
    }

    public function getDSN() : string{
        return "mysql:host={$this->hostname};port={$this->port};dbname={$this->nomBDD}";
    }
    public function getOptions() : array {
        // Option pour que toutes les chaines de caractères
        // en entrée et sortie de MySql soit dans le codage UTF-8
        return array(
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
        );
    }
}