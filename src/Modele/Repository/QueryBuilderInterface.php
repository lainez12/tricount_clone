<?php

namespace App\VeryBadSplit\Modele\Repository;

interface QueryBuilderInterface
{
    public function select(string $fields = '*'): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function insert(string $tableNom, string $columns): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function values(string $values): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function update(string $tableNom, string $set): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function delete(string $tableNom): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function from(string $table): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function where(string $condition): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function params(array $params): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function andWhere(string $condition, array $params = []): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function join(string $table, string $condition, string $type = 'INNER'): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function leftJoin(string $table, string $condition): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function rightJoin(string $table, string $condition): \App\VeryBadSplit\Modele\Repository\QueryBuilder;

    public function getSQL(): string;

    public function getParams(): array;

    public function execute(): array;
}