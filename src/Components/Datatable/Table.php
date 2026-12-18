<?php

namespace App\Components\Datatable;

/** @template T of object */
abstract class Table
{
    /** @param list<T> $rows */
    public function __construct(public readonly array $rows, private readonly TableState $tableState)
    {
    }


    /** @return list<Column<T>> */
    abstract public function columns(): array;

    abstract public function tableHeader(): string|null;

    /**
     * @return array<string, bool>
     */
    public function visibleColumns(): array
    {
        $defaultColumns = $this->defaultColumns();
        $hidden = explode(",", $this->tableState->hidden);
        foreach ($hidden as $state) {
            if (isset($defaultColumns[$state])) {
                $defaultColumns[$state] = false;
            }
        }

        return $defaultColumns;
    }


    /**
     * @return array<string, bool>
     */
    private function defaultColumns(): array
    {
        $columns = [];
        foreach ($this->columns() as $column) {
            if ($column->key !== null) {
                $columns[$column->key] = true;
            }
        }
        return $columns;
    }


}
