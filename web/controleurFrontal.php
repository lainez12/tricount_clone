<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\HttpFoundation\Request;

$requete = Request::createFromGlobals();
$response = App\VeryBadSplit\Controleur\RouteurURL2::traiterRequete($requete);
$response->send();