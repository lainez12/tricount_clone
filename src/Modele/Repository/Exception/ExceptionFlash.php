<?php

namespace App\VeryBadSplit\Modele\Repository\Exception;

use App\VeryBadSplit\Lib\TypeMessageFlash;

class ExceptionFlash extends \Exception {

    private string $typeMessageFlash;

    public function __construct(string $message,int $code, string $typeMessageFlash)
    {
        //["success", "info", "warning", "danger"]
        parent::__construct($message, $code);
        $this->typeMessageFlash = $typeMessageFlash;
    }

    public function getTypeMessageFlash(): string
    {
        return $this->typeMessageFlash;
    }
}