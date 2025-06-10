<?php

namespace App\VeryBadSplit\Modele\DataObject;

abstract class DataObject
{
    abstract function getId() : ?int;
    abstract function setId(int $id) : void;
    protected static array $notAccessibleProperties = [];

    public function __get($name)
    {
        if (in_array($name, static::$notAccessibleProperties)) {
            throw new \LogicException("l'acces est intedit pour '$name'");
        }
        $getter = 'get' . ucfirst($name);
        if (method_exists($this, $getter)) {
            return $this->$getter();
        }
        if (property_exists($this, $name)) {
            return $this->$name;
        }
        throw new \LogicException("Attribt '$name' n'est pas trouvé ");
    }

    public function __set($name, $value)
    {
        if (in_array($name, static::$notAccessibleProperties)) {
            throw new \LogicException("l'acces est intedit pour '$name'");
        }
        $setter = 'set' . ucfirst($name);
        if (method_exists($this, $setter)) {
            $this->$setter($value);
            return;
        }
        if (property_exists($this, $name)) {
            $this->$name = $value;
            return;
        }
        throw new \LogicException("Attribt '$name' n'est pas trouvé");
    }
}