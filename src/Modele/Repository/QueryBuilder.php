<?php

namespace App\VeryBadSplit\Modele\Repository;

use App\VeryBadSplit\Lib\TypeMessageFlash;
use App\VeryBadSplit\Modele\Repository\Exception\RepositoryException;
use PDO;

class QueryBuilder
{
    private string $sql = '';
    private array $params = [];
    private string $fieldsSelect = '';
    private bool $joinsSelectUse = false;
    private bool $whereUse = false;

    public function __construct(private ConnexionBaseDeDonneesInterface $bd){}
    public function select(string $fields = '*'): self {
        $this->sql .= "SELECT $fields ";
        $this->fieldsSelect = $fields;
        return $this;
    }

    public function selectAvecJoinToJson(string $tableJoin, array $fieldsJson, ?string $nomGroupJSON = null) : self
    {
        $fields = '';
        foreach ($fieldsJson as $field) {
            $fields .= '\''.$field.'\', '.$tableJoin.'.'.$field . ', ';
        }
        $fields = substr($fields, 0, -2);
        $this->joinsSelectUse = true;
        $tableJoin = $nomGroupJSON ?? $tableJoin;
        $this->sql .= ", JSON_ARRAYAGG(JSON_OBJECT($fields)) as $tableJoin ";
        return $this;
    }

    public function insert(string $tableNom, string $columns): self
    {
        $this->sql .= "INSERT INTO $tableNom($columns) ";
        return $this;
    }

    public function values(string $values): self
    {
        $this->sql .= " VALUES ($values) ";
        return $this;
    }

    public function update(string $tableNom, string $set): self
    {
        $this->sql .= "UPDATE $tableNom SET $set ";
        return $this;
    }

    public function delete(string $tableNom): self
    {
        $this->sql .= "DELETE FROM $tableNom ";
        return $this;
    }

    public function from(string $table): self {
        $this->sql .= "FROM $table ";
        return $this;
    }


    public function minus() :  self
    {
        $this->sql .= " EXCEPT ";
        return $this;
    }

    private function addWhere() : void
    {
        $this->sql .= ' WHERE ';
        $this->whereUse = true;
    }

    public function where(string $condition): self {
        if (!$this->whereUse)
            $this->addWhere();
        $this->sql .= " $condition ";
        return $this;
    }

    public function params(array $params): self
    {
        $this->params = array_merge($this->params, $params);
        return $this;
    }

    public function andWhere(string $condition): self {
        $this->and();
        $this->where($condition);
        return $this;
    }

    public function join(string $table, string $condition, string $type = 'INNER'): self
    {
        $this->sql .= "$type JOIN $table ON $condition ";
        return $this;
    }

    public function leftJoin(string $table, string $condition): self
    {
        return $this->join($table, $condition, 'LEFT');
    }

    public function rightJoin(string $table, string $condition): self
    {
        return $this->join($table, $condition, 'RIGHT');
    }

    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $this->sql .= "ORDER BY $field  $direction ";
        return $this;
    }

    public function and(): self
    {
        $this->sql .= " AND ";
        return $this;
    }

    public function or(): self
    {
        $this->sql .= " OR ";
        return $this;
    }

    public function whereLikeDebutFin(string $attribut, string $pattern): self
    {
        if (!$this->whereUse)
            $this->addWhere();
        $this->sql .= " $attribut LIKE BINARY $pattern ";
        return $this;
    }

    public function whereLikeDebut(string $attribut, string $pattern): self
    {
        if (!$this->whereUse)
            $this->addWhere();
        $this->sql .= " $attribut LIKE BINARY $pattern ";
        return $this;
    }

    public function getSQL(): string {
        return trim($this->sql);
    }

    public function getParams(): array {
        return $this->params;
    }

    public function groupByFinal()
    {
        $this->sql .= ' GROUP BY '.$this->fieldsSelect;
    }

    public function idLastInsert() : array
    {
        $this->sql .= 'SELECT LAST_INSERT_ID() as id;';
        return  $this->execute();
    }

    public function execute(): array {
        if ($this->joinsSelectUse)
            $this->groupByFinal();
        try {
            $stmt = $this->bd->getPdo()->prepare($this->getSQL());
            if (!empty($this->getParams())) {
                $stmt->execute($this->getParams());
            } else {
                $stmt->execute();
            }
        } catch (\PDOException $e){
            throw new RepositoryException("Erreur du serveur (query)", 500, TypeMessageFlash::DANGER->value);
        } catch (\Exception $e){
            throw new RepositoryException("Erreur du serveur (query)", 500, TypeMessageFlash::DANGER->value);
        } finally {
            $this->nettoyage();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function nettoyage() : void
    {
        $this->sql = '';
        $this->params = [];
        $this->fieldsSelect = '';
        $this->joinsSelectUse = false;
        $this->whereUse = false;
    }
}