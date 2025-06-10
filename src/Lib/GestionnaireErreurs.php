<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Controleur\ControleurGenerique;
use App\VeryBadSplit\Modele\Repository\EntityRepository;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use App\VeryBadSplit\Service\Exception\ServiceException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class GestionnaireErreurs
{
    public static function gererException(mixed $exception, ControleurGenerique $controleurGenerique, bool $requeteAPI) : Response
    {
        if ($requeteAPI) {
            return self::creerReponseJSON($exception);
        }

        if (ContexteRedirection::isRedirection()) {

            return self::gererRedirection($exception, $controleurGenerique);
        }

        return self::afficherPageErreur($exception, $controleurGenerique);
    }

    private static function gererRedirection(\Exception $exception, ControleurGenerique $controleurGenerique): Response
    {
        // Ajouter le message d'erreur en message flash
        $typeMessage = self::determinerTypeMessageFlash($exception);
        MessageFlash::ajouter($typeMessage, $exception->getMessage());


        return $controleurGenerique->redirection(ContexteRedirection::getRoute(), ContexteRedirection::getValeurs());
    }

    private static function afficherPageErreur(\Exception $exception, ControleurGenerique $controleurGenerique): Response
    {
        $statusCode = self::determinerStatusCode($exception);
        return $controleurGenerique->afficherErreur($exception->getMessage(), $statusCode);
    }

    private static function determinerTypeMessageFlash(\Exception $exception): string
    {
        // Pour l'instant:
            if ($exception instanceof ServiceException || $exception instanceof RepositoryException) {

                return $exception->getTypeMessageFlash();
            }
            return TypeMessageFlash::WARNING->value;

    }

    //     $exception instanceof ServiceWarningException => "warning",
    //     $exception instanceof ServiceException => "danger",
    private static function creerReponseJSON(\Exception $exception): JsonResponse
    {
        $statusCode = self::determinerStatusCode($exception);

        return new JsonResponse([
            'error' => $exception->getMessage(),
            'status' => $statusCode,
        ], $statusCode);
    }

    private static function determinerStatusCode(\Exception $exception): int
    {
        if ($exception->getCode() != 0) {
            return $exception->getCode();
        }
        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }

}