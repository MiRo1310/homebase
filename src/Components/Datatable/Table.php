<?php

namespace App\Components\Datatable;

/** @template T of object */
abstract class Table
{
    /** @param list<T> $rows */
    public function __construct(public readonly array $rows)
    {
    }

    /** @return list<Column<T>> */
    abstract public function columns(): array;

    abstract public function tableHeader(): string|null;
}
